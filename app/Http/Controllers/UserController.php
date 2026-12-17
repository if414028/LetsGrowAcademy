<?php

namespace App\Http\Controllers;

use App\Models\PerformanceCutoff;
use App\Models\SalesOrder;
use App\Models\User;
use App\Models\UserHierarchy;
use App\Services\HealthManagerAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private function isAdminLevel(User $user): bool
    {
        return $user->hasAnyRole(['Admin', 'Head Admin']);
    }

    private function denyIfTargetIsHeadAdmin(User $target, User $actor): void
    {
        // Admin tidak boleh edit/lihat Head Admin
        if ($target->hasRole('Head Admin') && !$actor->hasRole('Head Admin')) {
            abort(403, 'Kamu tidak punya akses untuk mengubah akun Head Admin.');
        }
    }

    public function index(Request $request)
    {
        $authUser = $request->user();
        abort_unless($authUser->hasAnyRole(['Admin', 'Head Admin', 'Health Manager']), 403);

        $q = trim((string) $request->get('q', ''));

        $users = User::query()
            ->with('roles')
            ->withExists(['subscriptions as is_subscriber' => fn ($query) => $query
                ->where('status', 'active')
                ->where('ends_at', '>', now())])
            ->when($authUser->hasRole('Health Manager'), function ($query) use ($authUser) {
                $query->whereIn('id', $this->downlinerIds((int) $authUser->id));
            })
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', "%{$q}%")
                        ->orWhere('full_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->latest()
            ->paginate(10)
            ->appends(['q' => $q]);

        return view('users.index', compact('users', 'q'));
    }

    private function downlinerIds(int $rootUserId)
    {
        $root = User::find($rootUserId);
        if ($root?->hasAnyRole(['Health Manager', 'Sales Manager'])) return $root->teamUserIds();
        $visited = collect();
        $queue = collect([$rootUserId]);

        while ($queue->isNotEmpty()) {
            $parentIds = $queue->all();
            $queue = collect();

            $childIds = UserHierarchy::query()
                ->whereIn('parent_user_id', $parentIds)
                ->pluck('child_user_id')
                ->map(fn($id) => (int) $id)
                ->diff($visited)
                ->values();

            $visited = $visited->merge($childIds)->unique()->values();
            $queue = $childIds;
        }

        return $visited;
    }

    public function show(User $user)
    {
        $authUser = request()->user();

        // Admin/Head Admin: bebas (dengan rule Head Admin tetap)
        if (!$this->isAdminLevel($authUser)) {
            // Non-admin boleh lihat diri sendiri atau downliner
            $allowed = $this->isDownliner($authUser->id, $user->id);

            if (!$allowed) {
                abort(403, 'Kamu hanya bisa melihat profil diri sendiri atau downliner kamu.');
            }
        }

        // Admin tidak boleh lihat Head Admin
        $this->denyIfTargetIsHeadAdmin($user, $authUser);

        // Roles
        $user->load(['roles', 'primaryAccount.roles']);

        $secondaryAccounts = collect();
        if (!$user->is_secondary_account) {
            $secondaryAccounts = $user->secondaryAccounts()
                ->where('is_secondary_account', true)
                ->with('roles')
                ->orderBy('name')
                ->get(['id', 'name', 'email']);
        }

        // Parent (referrer)
        $parentHierarchy = UserHierarchy::with('parentUser')
            ->where('child_user_id', $user->id)
            ->first();

        $parentUser = $parentHierarchy?->parentUser;

        $hmUser = $this->findHealthManagerForUser($user->id);
        $healthManagerOptions = User::role('Health Manager')->where('status', 'Active')
            ->where('id', '!=', $user->id)->orderBy('name')->get(['id', 'name', 'dst_code']);
        $transferablePlanners = $this->isAdminLevel($authUser) && $user->hasAnyRole(['Health Manager', 'Sales Manager'])
            ? HealthManagerAssignment::plannersForTransfer($user) : collect();

        // Direct reports (bawahan langsung)
        $childHierarchies = UserHierarchy::with('childUser.roles')
            ->where('parent_user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        $directReports = $childHierarchies
            ->map(fn($h) => $h->childUser)
            ->filter();

        $childrenCount = $directReports->count();

        [$from, $to, $isManual] = $this->normalizeDateRange(
            request()->get('from'),
            request()->get('to')
        );

        $cutoff = PerformanceCutoff::current();

        $defaultFrom = $cutoff?->start_date ?? Carbon::now()->startOfMonth()->subMonth()->toDateString();
        $defaultTo   = $cutoff?->end_date   ?? Carbon::now()->endOfMonth()->addMonth()->toDateString();

        if (!$isManual) {
            $from = $defaultFrom;
            $to   = $defaultTo;
        }

        $downlineTree = $this->buildDownlineTree($user->id, $from, $to, $isManual);

        return view('users.show', compact(
            'user',
            'secondaryAccounts',
            'parentUser',
            'childrenCount',
            'directReports',
            'downlineTree',
            'hmUser',
            'healthManagerOptions',
            'transferablePlanners'
        ));
    }

    public function create()
    {
        $authUser = request()->user();

        $roles = Role::query()
            ->orderBy('name')
            ->when(!$authUser->hasRole('Head Admin'), function ($q) {
                $q->where('name', '!=', 'Head Admin');
            })
            ->get();

        $roleRanks = config('roles.rank');

        $oldReferrer = null;
        if (old('referrer_user_id')) {
            $oldReferrer = User::with('roles')->find(old('referrer_user_id'));
        }

        $oldPrimaryAccount = null;
        if (old('primary_account_id')) {
            $oldPrimaryAccount = User::with('roles')->find(old('primary_account_id'));
        }

        $healthManagerOptions = User::role('Health Manager')->where('status', 'Active')->orderBy('name')->get();
        return view('users.create', compact('roles', 'roleRanks', 'oldReferrer', 'oldPrimaryAccount', 'healthManagerOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            // basic account
            'name' => ['required', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],

            // hierarchy & role
            'role' => ['required', 'string', 'exists:roles,name'],
            'referrer_user_id' => ['required', 'exists:users,id'],
            'health_manager_id' => $this->healthManagerRules(),
            'is_secondary_account' => ['nullable', 'boolean'],
            'primary_account_id' => [
                'nullable',
                'required_if:is_secondary_account,1',
                'integer',
                'exists:users,id',
            ],

            // ERD fields
            'status' => ['nullable', 'string', 'max:50'],
            'dst_code' => ['nullable', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'join_date' => ['nullable', 'date'],
            'city_of_domicile' => ['nullable', 'string', 'max:255'],

            // uploads
            'photo' => ['nullable', 'image', 'max:2048'],
            'id_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $referrer = User::with('roles')->findOrFail($validated['referrer_user_id']);

        $rankMap = config('roles.rank');
        $refRole = $referrer->getRoleNames()->first();
        $newRole = $validated['role'];

        $authUser = $request->user();

        $isSecondaryAccount = $request->boolean('is_secondary_account');
        $primaryAccount = null;

        if ($isSecondaryAccount) {
            $primaryAccount = User::query()
                ->whereKey($validated['primary_account_id'])
                ->where('is_secondary_account', false)
                ->whereHas('roles', fn ($query) => $query->whereIn('name', ['Health Planner', 'Health Manager']))
                ->first();

            if (!$primaryAccount) {
                return back()
                    ->withErrors(['primary_account_id' => 'Primary Account harus berupa akun utama HP atau HM.'])
                    ->withInput();
            }
        }

        if ($newRole === 'Head Admin' && !$authUser->hasRole('Head Admin')) {
            return back()
                ->withErrors(['role' => 'Kamu tidak punya akses untuk membuat user Head Admin.'])
                ->withInput();
        }

        if (!$refRole || !isset($rankMap[$refRole])) {
            return back()
                ->withErrors(['referrer_user_id' => 'Referrer belum punya role yang valid.'])
                ->withInput();
        }

        if (!isset($rankMap[$newRole])) {
            return back()
                ->withErrors(['role' => 'Role tidak dikenali di config roles.rank'])
                ->withInput();
        }

        // Reject incompatible roles instead of silently replacing the selected role.
        if ($rankMap[$newRole] < $rankMap[$refRole]) {
            return back()
                ->withErrors(['role' => "Role {$newRole} tidak boleh lebih tinggi dari referrer {$referrer->name} ({$refRole}). Pilih referrer dengan role setara atau lebih tinggi."])
                ->withInput();
        }

        $photoPath = $request->file('photo')?->store('users/photos', 'public');
        $idCardPath = $request->file('id_card')?->store('users/id-cards', 'public');

        $user = User::create([
            'name' => $validated['name'],
            'full_name' => $validated['full_name'] ?? null,
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),

            'status' => $validated['status'] ?? 'Active',
            'dst_code' => $validated['dst_code'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'phone_number' => $validated['phone_number'] ?? null,
            'join_date' => $validated['join_date'] ?? null,
            'city_of_domicile' => $validated['city_of_domicile'] ?? null,

            'photo' => $photoPath,
            'id_card' => $idCardPath,
            'is_secondary_account' => $isSecondaryAccount,
            'primary_account_id' => $primaryAccount?->id,
            'health_manager_id' => $newRole === 'Health Planner'
                ? ($validated['health_manager_id'] ?? HealthManagerAssignment::fromReferrer($referrer)?->id)
                : null,
        ]);

        $user->assignRole($newRole);
        if ($newRole === 'Health Manager' && !$user->hm_since) {
            $user->update(['hm_since' => now()->toDateString()]);
        }

        \App\Services\HealthManagerPeriods::sync($user, false);

        UserHierarchy::create([
            'parent_user_id' => $referrer->id,
            'child_user_id' => $user->id,
            'relation_type' => 'referral',
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $authUser = request()->user();

        if (!$this->isAdminLevel($authUser) && $authUser->id !== $user->id) {
            abort(403);
        }

        // Admin tidak boleh edit Head Admin
        $this->denyIfTargetIsHeadAdmin($user, $authUser);

        $user->load(['roles', 'primaryAccount.roles']);

        $roles = Role::query()
            ->orderBy('name')
            ->when(!$authUser->hasRole('Head Admin'), function ($q) {
                $q->where('name', '!=', 'Head Admin');
            })
            ->get();

        $currentReferrer = UserHierarchy::with('parentUser.roles')
            ->where('child_user_id', $user->id)
            ->first()?->parentUser;

        $selectedPrimaryAccount = old('primary_account_id')
            ? User::with('roles')->find(old('primary_account_id'))
            : $user->primaryAccount;

        $healthManagerOptions = User::role('Health Manager')->where('status', 'Active')
            ->where('id', '!=', $user->id)->orderBy('name')->get();
        $selectedHealthManager = $user->health_manager_id ? User::find($user->health_manager_id) : null;
        $transferablePlannerCount = $user->hasRole('Health Manager')
            ? HealthManagerAssignment::plannersForTransfer($user)->count() : 0;
        return view('users.edit', compact('user', 'roles', 'currentReferrer', 'selectedPrimaryAccount', 'healthManagerOptions', 'selectedHealthManager', 'transferablePlannerCount'));
    }

    public function update(Request $request, User $user)
    {
        $authUser = request()->user();

        if (!$this->isAdminLevel($authUser) && $authUser->id !== $user->id) {
            abort(403);
        }

        // Admin tidak boleh update Head Admin
        $this->denyIfTargetIsHeadAdmin($user, $authUser);

        // =========================
        // NON-ADMIN (self update)
        // =========================
        if (!$this->isAdminLevel($authUser)) {
            $validated = $request->validate([
                'photo' => ['nullable', 'image', 'max:2048'],
                'id_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
                'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            ]);

            if ($request->hasFile('photo')) {
                $validated['photo'] = $request->file('photo')->store('users/photos', 'public');
            }

            if ($request->hasFile('id_card')) {
                $validated['id_card'] = $request->file('id_card')->store('users/id-cards', 'public');
            }

            if (empty($validated['password'] ?? null)) {
                unset($validated['password']);
            } else {
                $validated['password'] = Hash::make($validated['password']);
            }

            $user->update($validated);

            return redirect()
                ->route('users.show', $user)
                ->with('success', 'Profile berhasil diupdate.');
        }

        // =========================
        // ADMIN (full update)
        // =========================
        $validated = $request->validate([
            // basic
            'name' => ['required', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'phone_number' => ['nullable', 'string', 'max:30'],

            // profile/employment
            'status' => ['nullable', 'in:Active,Inactive'],
            'dst_code' => ['nullable', 'string', 'max:50'],
            'city_of_domicile' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'join_date' => ['nullable', 'date'],
            'hm_since' => ['nullable', 'date', 'before_or_equal:today'],

            // role & referrer
            'role' => ['required', 'string', 'exists:roles,name'],
            'referrer_user_id' => ['required', 'exists:users,id'],
            'health_manager_id' => $this->healthManagerRules($user),
            'replacement_health_manager_id' => $this->healthManagerRules(),
            'is_secondary_account' => ['nullable', 'boolean'],
            'primary_account_id' => [
                'nullable',
                'required_if:is_secondary_account,1',
                'integer',
                'exists:users,id',
            ],

            // uploads
            'photo' => ['nullable', 'image', 'max:2048'],
            'id_card' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],

            // password
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('users/photos', 'public');
        }

        if ($request->hasFile('id_card')) {
            $validated['id_card'] = $request->file('id_card')->store('users/id-cards', 'public');
        }

        $role = $validated['role'];
        $referrerId = (int) $validated['referrer_user_id'];
        $manualHmSince = $authUser->hasRole('Head Admin')
            ? ($validated['hm_since'] ?? null)
            : null;
        $isSecondaryAccount = $request->boolean('is_secondary_account');
        $primaryAccount = null;

        if ($isSecondaryAccount) {
            if ($user->secondaryAccounts()->exists()) {
                return back()
                    ->withErrors([
                        'is_secondary_account' => 'User ini masih menjadi Primary Account. Pindahkan secondary account miliknya terlebih dahulu.',
                    ])
                    ->withInput();
            }

            $primaryAccount = User::query()
                ->whereKey($validated['primary_account_id'])
                ->where('id', '!=', $user->id)
                ->where('is_secondary_account', false)
                ->whereHas('roles', fn($query) => $query->whereIn('name', ['Health Planner', 'Health Manager']))
                ->first();

            if (!$primaryAccount) {
                return back()
                    ->withErrors(['primary_account_id' => 'Primary Account harus berupa akun utama HP atau HM dan tidak boleh diri sendiri.'])
                    ->withInput();
            }
        }

        $validated['is_secondary_account'] = $isSecondaryAccount;
        $validated['primary_account_id'] = $primaryAccount?->id;

        unset($validated['role'], $validated['referrer_user_id'], $validated['hm_since'], $validated['replacement_health_manager_id']);

        if ($role === 'Head Admin' && !$authUser->hasRole('Head Admin')) {
            return back()
                ->withErrors(['role' => 'Kamu tidak punya akses untuk assign role Head Admin.'])
                ->withInput();
        }

        $referrer = User::with('roles')->findOrFail($referrerId);

        if ($referrer->id === $user->id) {
            return back()
                ->withErrors(['referrer_user_id' => 'Referrer tidak boleh diri sendiri.'])
                ->withInput();
        }

        // Cegah loop: referrer tidak boleh anak/downline dari user ini
        if ($this->isDescendantOrSelf($referrer->id, $user->id)) {
            return back()
                ->withErrors(['referrer_user_id' => 'Referrer tidak boleh berasal dari downline user ini.'])
                ->withInput();
        }

        $rankMap = config('roles.rank');

        $resolvedRoleOrError = $this->resolveRoleByReferrerRule(
            referrer: $referrer,
            requestedRole: $role,
            actor: $authUser,
            rankMap: $rankMap,
            existingUser: $user
        );

        if (is_string($resolvedRoleOrError) && str_starts_with($resolvedRoleOrError, 'ERROR:')) {
            return back()
                ->withErrors(['referrer_user_id' => mb_substr($resolvedRoleOrError, 6)])
                ->withInput();
        }

        $role = $resolvedRoleOrError;

        if (empty($validated['password'] ?? null)) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        DB::transaction(function () use ($user, $validated, $role, $referrer, $authUser, $manualHmSince, $request) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $user->refresh();
            $wasHealthManager = $user->hasRole('Health Manager');
            $transferIds = $wasHealthManager && $role === 'Sales Manager'
                ? HealthManagerAssignment::plannersForTransfer($user)->pluck('id') : collect();
            $replacementId = $request->integer('replacement_health_manager_id');
            if ($transferIds->isNotEmpty() && (! $replacementId || $replacementId === (int) $user->id)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'replacement_health_manager_id' => 'Pilih HM pengganti untuk seluruh HP sebelum mempromosikan HM menjadi SM.',
                ]);
            }
            if ($transferIds->isNotEmpty()) {
                $replacement = User::whereKey($replacementId)->lockForUpdate()->firstOrFail();
                if (! $replacement->hasRole('Health Manager') || $replacement->status !== 'Active') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['replacement_health_manager_id' => 'Pilih Health Manager yang aktif.']);
                }
            }
            $oldManagerId = HealthManagerAssignment::managerFor($user)?->id;
            $promotedTeamIds = ! $wasHealthManager && $role === 'Health Manager'
                ? User::role('Health Planner')->whereIn('id', $user->downlineUserIds())->get()
                    ->filter(fn ($hp) => HealthManagerAssignment::managerFor($hp)?->id === $oldManagerId)->pluck('id')
                : collect();
            $validated['health_manager_id'] = $role === 'Health Planner'
                ? ($request->has('health_manager_id')
                    ? ($validated['health_manager_id'] ?? HealthManagerAssignment::fromReferrer($referrer)?->id)
                    : ($user->health_manager_id ?? HealthManagerAssignment::fromReferrer($referrer)?->id))
                : null;
            $user->update($validated);
            $user->syncRoles([$role]);

            if ($role === 'Health Manager') {
                if ($authUser->hasRole('Head Admin') && $manualHmSince) {
                    $user->update(['hm_since' => $manualHmSince]);
                } elseif (!$wasHealthManager) {
                    $user->update(['hm_since' => now()->toDateString()]);
                }
            }

            \App\Services\HealthManagerPeriods::sync($user, $wasHealthManager);

            UserHierarchy::updateOrCreate(
                ['child_user_id' => $user->id],
                [
                    'parent_user_id' => $referrer->id,
                    'relation_type' => 'referral',
                ]
            );
            if ($transferIds->isNotEmpty()) {
                User::whereIn('id', $transferIds)->update(['health_manager_id' => $replacementId]);
            }
            if ($promotedTeamIds->isNotEmpty()) {
                User::whereIn('id', $promotedTeamIds)->update(['health_manager_id' => $user->id]);
            }
        });

        return redirect()->route('users.show', $user)->with('success', 'User updated successfully.');
    }

    private function healthManagerRules(?User $planner = null): array
    {
        return ['nullable', 'integer', 'exists:users,id', function ($attribute, $value, $fail) use ($planner) {
            if ($attribute === 'health_manager_id' && $planner?->health_manager_id === (int) $value) return;
            $manager = User::find($value);
            if (! $manager?->hasRole('Health Manager') || $manager->status !== 'Active') {
                $fail('Pilih Health Manager yang aktif.');
            }
        }];
    }

    public function transferHealthPlanners(Request $request, User $user)
    {
        abort_unless($this->isAdminLevel($request->user()), 403);
        abort_unless($user->hasAnyRole(['Health Manager', 'Sales Manager']), 422);
        $request->validate(['health_manager_id' => array_merge(['required'], $this->healthManagerRules())]);
        $destinationId = $request->integer('health_manager_id');
        if ($destinationId === (int) $user->id) {
            throw \Illuminate\Validation\ValidationException::withMessages(['health_manager_id' => 'Pilih HM tujuan yang berbeda.']);
        }
        $count = HealthManagerAssignment::transferPlanners($user, User::findOrFail($destinationId))->count();

        return redirect()->route('users.show', $user)->with('success', $count.' HP berhasil dialihkan ke HM tujuan. Referrer tetap.');
    }

    public function searchReferrers(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $roleRanks = config('roles.rank');

        $users = User::query()
            ->with('roles')
            ->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->orderBy('name')
            ->limit(12)
            ->get()
            ->map(function ($u) use ($roleRanks) {
                $role = $u->getRoleNames()->first();

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $role,
                    'rank' => $role ? ($roleRanks[$role] ?? 999) : 999,
                    'label' => "{$u->name} ({$u->email}) - " . ($role ?? '-'),
                ];
            });

        return response()->json($users);
    }

    public function searchPrimaryAccounts(Request $request)
    {
        $q = trim((string) $request->get('q', ''));
        $excludeId = (int) $request->get('exclude', 0);

        $users = User::query()
            ->with('roles')
            ->where('is_secondary_account', false)
            ->when($excludeId > 0, fn($query) => $query->where('users.id', '!=', $excludeId))
            ->whereHas('roles', fn ($query) => $query->whereIn('name', ['Health Planner', 'Health Manager']))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($search) use ($q) {
                    $search->where('name', 'like', "%{$q}%")
                        ->orWhere('full_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(function (User $user) {
                $role = $user->getRoleNames()->first();

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                    'label' => "{$user->name} ({$user->email}) - {$role}",
                ];
            });

        return response()->json($users);
    }

    public function bulkUploadForm()
    {
        $authUser = request()->user();

        if (!$this->isAdminLevel($authUser)) {
            abort(403);
        }

        return view('users.bulk-upload');
    }

    public function bulkUploadTemplate()
    {
        $authUser = request()->user();

        if (!$this->isAdminLevel($authUser)) {
            abort(403);
        }

        $lines = [
            "name,full_name,email,password,role,referrer_email,status,dst_code,date_of_birth,phone_number,join_date,city_of_domicile",
            "Lala,Lala Herlina,lala@example.com,Password123!,Health Planner,hm@example.com,Active,DST001,1996-08-20,08123456789,2026-02-01,Jakarta",
        ];

        $csv = implode("\n", $lines) . "\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users-bulk-template.csv"',
        ]);
    }

    public function bulkUploadStore(Request $request)
    {
        $authUser = $request->user();

        if (!$this->isAdminLevel($authUser)) {
            abort(403);
        }

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return back()->withErrors(['file' => 'File tidak bisa dibaca.']);
        }

        $header = fgetcsv($handle);
        if (!$header) {
            fclose($handle);
            return back()->withErrors(['file' => 'CSV kosong / header tidak ditemukan.']);
        }

        $header = array_map(fn($h) => trim(mb_strtolower((string) $h)), $header);

        $requiredHeaders = [
            'name',
            'email',
            'role',
            'referrer_email',
        ];

        foreach ($requiredHeaders as $rh) {
            if (!in_array($rh, $header, true)) {
                fclose($handle);
                return back()->withErrors(['file' => "Header wajib tidak ada: {$rh}"]);
            }
        }

        $rows = [];
        $rowNumber = 1;
        while (($data = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if (count(array_filter($data, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($header as $i => $key) {
                $row[$key] = isset($data[$i]) ? trim((string) $data[$i]) : null;
            }
            $row['_row'] = $rowNumber;

            $rows[] = $row;
        }

        fclose($handle);

        if (count($rows) === 0) {
            return back()->withErrors(['file' => 'Tidak ada data user yang bisa diproses (selain header).']);
        }

        $success = [];
        $failed  = [];

        $referrerEmails = collect($rows)
            ->pluck('referrer_email')
            ->filter()
            ->map(fn($e) => mb_strtolower($e))
            ->unique()
            ->values();

        $referrersByEmail = User::query()
            ->with('roles')
            ->whereIn(DB::raw('LOWER(email)'), $referrerEmails->all())
            ->get()
            ->keyBy(fn($u) => mb_strtolower($u->email));

        $rankMap = config('roles.rank');

        foreach ($rows as $row) {
            $rowIdx = $row['_row'];

            $v = Validator::make($row, [
                'name' => ['required', 'string', 'max:255'],
                'full_name' => ['nullable', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['nullable', 'string', 'min:8'],
                'role' => ['required', 'string', 'exists:roles,name'],
                'referrer_email' => ['required', 'email'],

                'status' => ['nullable', 'in:Active,Inactive'],
                'dst_code' => ['nullable', 'string', 'max:50'],
                'date_of_birth' => ['nullable', 'date'],
                'phone_number' => ['nullable', 'string', 'max:30'],
                'join_date' => ['nullable', 'date'],
                'city_of_domicile' => ['nullable', 'string', 'max:255'],
            ]);

            if ($v->fails()) {
                $failed[] = [
                    'row' => $rowIdx,
                    'email' => $row['email'] ?? null,
                    'errors' => $v->errors()->all(),
                ];
                continue;
            }

            $emailLower = mb_strtolower($row['email']);
            $refEmailLower = mb_strtolower($row['referrer_email']);

            if (User::query()->whereRaw('LOWER(email) = ?', [$emailLower])->exists()) {
                $failed[] = [
                    'row' => $rowIdx,
                    'email' => $row['email'],
                    'errors' => ['Email sudah terdaftar.'],
                ];
                continue;
            }

            $referrer = $referrersByEmail->get($refEmailLower);
            if (!$referrer) {
                $failed[] = [
                    'row' => $rowIdx,
                    'email' => $row['email'],
                    'errors' => ["Referrer tidak ditemukan: {$row['referrer_email']}"],
                ];
                continue;
            }

            $newRoleRequested = $row['role'];

            $resolvedRoleOrError = $this->resolveRoleByReferrerRule(
                referrer: $referrer,
                requestedRole: $newRoleRequested,
                actor: $authUser,
                rankMap: $rankMap
            );

            if (is_string($resolvedRoleOrError) && str_starts_with($resolvedRoleOrError, 'ERROR:')) {
                $failed[] = [
                    'row' => $rowIdx,
                    'email' => $row['email'],
                    'errors' => [mb_substr($resolvedRoleOrError, 6)],
                ];
                continue;
            }

            $finalRole = $resolvedRoleOrError;
            $plainPassword = $row['password'] ?: Str::random(12);

            try {
                DB::transaction(function () use ($row, $referrer, $finalRole, $plainPassword, &$success, $rowIdx) {
                    $user = User::create([
                        'name' => $row['name'],
                        'full_name' => $row['full_name'] ?: null,
                        'email' => $row['email'],
                        'password' => Hash::make($plainPassword),

                        'status' => $row['status'] ?: 'Active',
                        'dst_code' => $row['dst_code'] ?: null,
                        'date_of_birth' => $row['date_of_birth'] ?: null,
                        'phone_number' => $row['phone_number'] ?: null,
                        'join_date' => $row['join_date'] ?: null,
                        'city_of_domicile' => $row['city_of_domicile'] ?: null,
                        'health_manager_id' => $finalRole === 'Health Planner'
                            ? HealthManagerAssignment::fromReferrer($referrer)?->id : null,
                    ]);

                    $user->assignRole($finalRole);
                    if ($finalRole === 'Health Manager' && !$user->hm_since) {
                        $user->update(['hm_since' => now()->toDateString()]);
                    }

                    \App\Services\HealthManagerPeriods::sync($user, false);

                    UserHierarchy::create([
                        'parent_user_id' => $referrer->id,
                        'child_user_id' => $user->id,
                        'relation_type' => 'referral',
                    ]);

                    $success[] = [
                        'row' => $rowIdx,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $finalRole,
                        'referrer_email' => $referrer->email,
                        'generated_password' => $row['password'] ? null : $plainPassword,
                    ];
                });
            } catch (\Throwable $e) {
                $failed[] = [
                    'row' => $rowIdx,
                    'email' => $row['email'],
                    'errors' => ["Gagal simpan: " . $e->getMessage()],
                ];
            }
        }

        return back()->with([
            'bulk_success' => $success,
            'bulk_failed' => $failed,
        ]);
    }

    private function resolveRoleByReferrerRule(User $referrer, string $requestedRole, User $actor, array $rankMap, ?User $existingUser = null): string
    {
        if ($requestedRole === 'Head Admin' && !$actor->hasRole('Head Admin')) {
            return 'ERROR:Kamu tidak punya akses untuk membuat user Head Admin.';
        }

        $refRole = $referrer->getRoleNames()->first();

        if (!$refRole || !isset($rankMap[$refRole])) {
            return 'ERROR:Referrer belum punya role yang valid.';
        }

        if (!isset($rankMap[$requestedRole])) {
            return 'ERROR:Role tidak dikenali di config roles.rank';
        }

        // Promotion changes the role without moving the existing referral branch.
        // Keep allowing profile edits after the user has become an HM under an HP.
        if ($refRole === 'Health Planner' && $requestedRole === 'Health Manager'
            && $existingUser?->hasAnyRole(['Health Planner', 'Health Manager'])) {
            return $requestedRole;
        }
        if ($refRole === 'Health Planner' && $requestedRole === 'Sales Manager'
            && $existingUser?->hasRole('Health Manager')) {
            return $requestedRole;
        }

        if ($rankMap[$requestedRole] < $rankMap[$refRole]) {
            return "ERROR:Role {$requestedRole} tidak boleh lebih tinggi dari referrer {$referrer->name} ({$refRole}). Pilih referrer dengan role setara atau lebih tinggi.";
        }

        return $requestedRole;
    }

    private function isDescendantOrSelf(int $possibleDescendantId, int $rootUserId): bool
    {
        if ($possibleDescendantId === $rootUserId) {
            return true;
        }

        $exists = DB::selectOne("
            WITH RECURSIVE downline AS (
                SELECT child_user_id
                FROM user_hierarchies
                WHERE parent_user_id = ?

                UNION ALL

                SELECT uh.child_user_id
                FROM user_hierarchies uh
                INNER JOIN downline d ON uh.parent_user_id = d.child_user_id
            )
            SELECT 1 AS ok
            FROM downline
            WHERE child_user_id = ?
            LIMIT 1
        ", [$rootUserId, $possibleDescendantId]);

        return !is_null($exists);
    }

    private function buildDownlineTree(int $rootUserId, string $from, string $to, bool $isManual): array
    {
        $rows = DB::select("
            WITH RECURSIVE downline AS (
                SELECT parent_user_id, child_user_id, 1 AS depth
                FROM user_hierarchies
                WHERE parent_user_id = ?

                UNION ALL

                SELECT uh.parent_user_id, uh.child_user_id, d.depth + 1
                FROM user_hierarchies uh
                INNER JOIN downline d ON uh.parent_user_id = d.child_user_id
                WHERE d.depth < 20
            )
            SELECT parent_user_id, child_user_id, depth
            FROM downline
            ORDER BY depth, parent_user_id, child_user_id
        ", [$rootUserId]);

        $userIds = collect($rows)
            ->flatMap(fn($r) => [$r->parent_user_id, $r->child_user_id])
            ->push($rootUserId)
            ->unique()
            ->values()
            ->all();

        $users = User::query()
            ->select(['id', 'name', 'phone_number', 'photo'])
            ->with('roles')
            ->whereIn('id', $userIds)
            ->get()
            ->keyBy('id');

        $subscriberIds = DB::table('subscriptions')
            ->whereIn('user_id', $userIds)
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->flip();

        $joinUnits = function ($q, string $soAlias = 'so') {
            return $q
                ->leftJoin('sales_order_items as soi', function ($join) use ($soAlias) {
                    $join->on('soi.sales_order_id', '=', "{$soAlias}.id")
                        ->whereNull('soi.parent_item_id');
                })
                ->leftJoin('products as p', 'p.id', '=', 'soi.product_id');
        };

        $rowUnitExpr = "soi.qty";

        $metricsQ = DB::table('sales_orders as so')
            ->whereNull('so.deleted_at')
            ->whereIn('so.sales_user_id', $userIds);

        if ($isManual) {
            $this->applyPerformanceScopeFilterForUserTree($metricsQ, $from, $to, false);
        } else {
            $this->applyPerformanceScopeFilterForUserTree($metricsQ, $from, $to, true);
        }

        $metricsQ = $joinUnits($metricsQ, 'so');

        $metricsRows = $metricsQ
            ->selectRaw("
                so.sales_user_id,

                COALESCE(SUM(
                    CASE
                        WHEN COALESCE(so.is_recurring, 0) = 0
                        AND so.ccp_status = 'menunggu pengecekan'
                        AND (so.status = 'menunggu verifikasi' OR so.status = 'dibatalkan')
                        THEN {$rowUnitExpr} ELSE 0
                    END
                ), 0) as total_key_in,

                COALESCE(SUM(
                    CASE
                        WHEN so.status = 'selesai'
                        THEN {$rowUnitExpr} ELSE 0
                    END
                ), 0) as total_net_sales
            ")
            ->groupBy('so.sales_user_id')
            ->get()
            ->keyBy('sales_user_id');

        $childrenByParent = [];
        foreach ($rows as $r) {
            $childrenByParent[$r->parent_user_id][] = $r->child_user_id;
        }

        $buildNode = function ($userId) use (&$buildNode, $users, $childrenByParent, $metricsRows, $subscriberIds) {
            $u = $users->get($userId);

            if (!$u) {
                return null;
            }

            $metric = $metricsRows->get($u->id);

            $children = collect($childrenByParent[$userId] ?? [])
                ->map(fn($cid) => $buildNode($cid))
                ->filter()
                ->values()
                ->all();

            return [
                'id' => $u->id,
                'name' => $u->name ?? '-',
                'phone_number' => $u->phone_number ?? '-',
                'photo' => $u->photo,
                'role' => $u->getRoleNames()->first(),
                'is_subscriber' => $subscriberIds->has((int) $u->id),
                'total_key_in' => (int) ($metric->total_key_in ?? 0),
                'total_net_sales' => (int) ($metric->total_net_sales ?? 0),
                'children' => $children,
            ];
        };

        return $buildNode($rootUserId) ?? [
            'id' => $rootUserId,
            'name' => '-',
            'phone_number' => '-',
            'photo' => null,
            'children' => [],
        ];
    }

    private function normalizeDateRange(?string $from, ?string $to): array
    {
        $from = trim((string) $from);
        $to   = trim((string) $to);

        $from = $from !== '' ? $from : null;
        $to   = $to !== '' ? $to : null;

        $isManual = (bool) ($from || $to);

        if ($isManual) {
            if ($from && !$to) {
                $to = Carbon::parse($from)->endOfMonth()->toDateString();
            }
            if (!$from && $to) {
                $from = Carbon::parse($to)->startOfMonth()->toDateString();
            }
        }

        return [$from, $to, $isManual];
    }

    private function applyPerformanceScopeFilterForUserTree($q, string $from, string $to, bool $withCarryOver = true): void
    {
        $carryFrom = Carbon::parse($from)->subMonthNoOverflow()->toDateString();

        $q->where(function ($w) use ($from, $to, $carryFrom, $withCarryOver) {
            // A. SO key-in dalam periode
            $w->where(function ($a) use ($from, $to) {
                $a->whereNotNull('so.key_in_at')
                    ->whereDate('so.key_in_at', '>=', $from)
                    ->whereDate('so.key_in_at', '<=', $to);
            });

            // B. SO selesai dan install dalam periode
            $w->orWhere(function ($a) use ($from, $to) {
                $a->where('so.status', 'selesai')
                    ->whereNotNull('so.install_date')
                    ->whereDate('so.install_date', '>=', $from)
                    ->whereDate('so.install_date', '<=', $to);
            });

            // C. Carry over recurring dari periode sebelumnya
            if ($withCarryOver) {
                $w->orWhere(function ($x) use ($carryFrom, $from) {
                    $x->whereNotNull('so.key_in_at')
                        ->whereDate('so.key_in_at', '>=', $carryFrom)
                        ->whereDate('so.key_in_at', '<', $from)
                        ->where(function ($carry) {
                            $carry
                                ->where(function ($a) {
                                    $a->whereRaw('COALESCE(so.is_recurring,0) = 1')
                                        ->where('so.ccp_status', 'menunggu pengecekan')
                                        ->where('so.status', 'menunggu verifikasi');
                                })
                                ->orWhere(function ($a) {
                                    $a->whereRaw('COALESCE(so.is_recurring,0) = 1')
                                        ->where('so.ccp_status', 'disetujui')
                                        ->where('so.status', 'menunggu jadwal');
                                })
                                ->orWhere(function ($a) {
                                    $a->whereRaw('COALESCE(so.is_recurring,0) = 1')
                                        ->where('so.ccp_status', 'disetujui')
                                        ->where('so.status', 'dijadwalkan');
                                })
                                ->orWhere(function ($a) {
                                    $a->whereRaw('COALESCE(so.is_recurring,0) = 1')
                                        ->where('so.ccp_status', 'disetujui')
                                        ->whereIn('so.status', ['ditunda', 'gagal penelponan']);
                                });
                        });
                });
            }
        });
    }

    private function isDownliner(int $rootUserId, int $targetUserId): bool
    {
        if ($rootUserId === $targetUserId) {
            return true;
        }
        $root = User::find($rootUserId);
        if ($root?->hasAnyRole(['Health Manager', 'Sales Manager'])) return $root->teamUserIds()->contains($targetUserId);

        $exists = DB::selectOne("
            WITH RECURSIVE downline AS (
                SELECT child_user_id
                FROM user_hierarchies
                WHERE parent_user_id = ?

                UNION ALL

                SELECT uh.child_user_id
                FROM user_hierarchies uh
                INNER JOIN downline d ON uh.parent_user_id = d.child_user_id
            )
            SELECT 1 AS ok
            FROM downline
            WHERE child_user_id = ?
            LIMIT 1
        ", [$rootUserId, $targetUserId]);

        return !is_null($exists);
    }

    private function findHealthManagerForUser(int $userId): ?User
    {
        $user = User::find($userId);
        return $user ? HealthManagerAssignment::managerFor($user) : null;
    }
}
