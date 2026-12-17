<x-dashboard-layout>
    <div class="flex items-start justify-between gap-6">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">User Detail</h1>
            <p class="mt-2 text-gray-500">Detail information for this user</p>
        </div>

        <div class="flex items-center gap-2">
            @can('update', $user)
                <a href="{{ route('users.edit', $user) }}"
                    class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                    Edit
                </a>
            @endcan
        </div>
    </div>

    @if (session('success'))
        <div class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">{{ session('success') }}</div>
    @endif
    @if ($transferablePlanners->isNotEmpty())
        <section class="mt-6 rounded-2xl border bg-white p-6 shadow-sm" aria-labelledby="transfer-hp-title">
            <h2 id="transfer-hp-title" class="text-lg font-semibold">Alihkan tim HP ke HM lain</h2>
            <p class="mt-2 text-sm text-gray-600">Ada {{ $transferablePlanners->count() }} HP dalam tim ini, termasuk akun Inactive. Seluruh NS mereka akan mengikuti HM tujuan. Referrer tetap.</p>
            <details class="mt-3 text-sm text-gray-600">
                <summary class="cursor-pointer font-medium">Lihat HP yang akan dialihkan</summary>
                <ul class="mt-2 max-h-64 space-y-1 overflow-auto">
                    @foreach ($transferablePlanners as $planner)
                        <li>{{ $planner->name }} — {{ $planner->dst_code ?: '#'.$planner->id }} ({{ $planner->status }})</li>
                    @endforeach
                </ul>
            </details>
            <form method="POST" action="{{ route('users.transfer-health-planners', $user) }}" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                @csrf
                <div class="sm:min-w-72">
                    <label for="transfer_health_manager_id" class="text-sm font-medium text-gray-700">HM tujuan</label>
                    <select id="transfer_health_manager_id" name="health_manager_id" required class="mt-1 w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Pilih HM tujuan</option>
                        @foreach ($healthManagerOptions as $manager)
                            <option value="{{ $manager->id }}" @selected((int) old('health_manager_id') === (int) $manager->id)>{{ $manager->name }}{{ $manager->dst_code ? ' — '.$manager->dst_code : '' }}</option>
                        @endforeach
                    </select>
                    @error('health_manager_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Alihkan {{ $transferablePlanners->count() }} HP</button>
            </form>
        </section>
    @endif

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left: Profile card --}}
        <div class="lg:col-span-1">
            <div class="rounded-2xl bg-white shadow-sm border p-6">
                <div class="flex items-center gap-4">
                    <div class="h-14 w-14 rounded-full overflow-hidden bg-gray-100 flex items-center justify-center">
                        @if (!empty($user->photo))
                            <img src="{{ asset('storage/' . $user->photo) }}" alt="{{ $user->name }}"
                                class="h-full w-full object-cover">
                        @else
                            <span
                                class="text-lg font-bold text-white bg-blue-600 h-full w-full flex items-center justify-center">
                                {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                            </span>
                        @endif
                    </div>


                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-lg font-semibold text-gray-900 truncate">{{ $user->name }}</p>
                            @if ($user->hasActiveSubscription())
                                <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wider text-amber-700">
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l2.4 4.86 5.36.78-3.88 3.78.92 5.34L12 15.24 7.2 17.76l.92-5.34-3.88-3.78 5.36-.78L12 3z" /></svg>
                                    Subscriber
                                </span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="mt-4">
                    <p class="text-xs text-gray-500">Roles</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @forelse($user->roles as $role)
                            <span
                                class="inline-flex items-center rounded-full bg-blue-50 text-blue-700 px-3 py-1 text-xs font-semibold">
                                {{ $role->name }}
                            </span>
                        @empty
                            <span class="text-gray-400 text-sm">-</span>
                        @endforelse
                    </div>
                </div>

                <div class="mt-6 border-t pt-4 space-y-3">
                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-gray-500">Status</p>
                        <span class="text-sm font-semibold text-gray-900">
                            {{ $user->status ?? '-' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-4">
                        <p class="text-sm text-gray-500">DST Code</p>
                        <span class="text-sm font-semibold text-gray-900">
                            {{ $user->dst_code ?? '-' }}
                        </span>
                    </div>
                </div>

                {{-- Photo --}}
                <div class="mt-6">
                    <p class="text-sm text-gray-500">Photo</p>

                    @if (!empty($user->photo))
                        <a href="{{ asset('storage/' . $user->photo) }}" target="_blank" rel="noopener"
                            class="mt-2 block overflow-hidden rounded-xl border hover:opacity-95">
                            <img src="{{ asset('storage/' . $user->photo) }}" alt="User Photo"
                                class="w-full h-56 object-cover">
                        </a>
                        <a href="{{ asset('storage/' . $user->photo) }}" target="_blank" rel="noopener"
                            class="mt-2 inline-block text-sm font-semibold text-blue-600 hover:underline">
                            Open Photo
                        </a>
                    @else
                        <p class="mt-2 text-sm text-gray-400">-</p>
                    @endif
                </div>

                {{-- ID Card --}}
                <div class="mt-6">
                    <div>
                        <p class="text-sm text-gray-500">ID Card</p>

                        @if (!empty($user->id_card))
                            @php
                                $idCardUrl = asset('storage/' . $user->id_card);
                                $extension = pathinfo($user->id_card, PATHINFO_EXTENSION);
                            @endphp

                            @if (in_array(strtolower($extension), ['jpg', 'jpeg', 'png']))
                                {{-- Preview Image --}}
                                <div class="mt-2 rounded-xl border overflow-hidden max-w-xs">
                                    <img src="{{ $idCardUrl }}" alt="ID Card {{ $user->name }}"
                                        class="w-full h-auto object-contain bg-gray-50">
                                </div>

                                <a href="{{ $idCardUrl }}" target="_blank"
                                    class="mt-2 inline-block text-sm font-semibold text-blue-600 hover:underline">
                                    Open ID Card
                                </a>
                            @else
                                {{-- PDF / Other --}}
                                <a href="{{ $idCardUrl }}" target="_blank"
                                    class="inline-flex items-center gap-2 text-sm font-semibold text-blue-600 hover:underline mt-2">
                                    📄 Open ID Card (PDF)
                                </a>
                            @endif
                        @else
                            <p class="mt-1 text-gray-400">-</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Right: Details --}}
        <div class="lg:col-span-2">
            <div class="rounded-2xl bg-white shadow-sm border p-6">
                <h2 class="text-lg font-semibold text-gray-900">Profile Details</h2>

                <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="text-sm text-gray-500">Full Name</p>
                        <p class="mt-1 text-base font-semibold text-gray-900">
                            {{ $user->full_name ?? '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Phone Number</p>
                        <p class="mt-1 text-base font-semibold">
                            @if ($user->whatsapp_url)
                                <a href="{{ $user->whatsapp_url }}" target="_blank"
                                    class="text-blue-600 hover:underline">
                                    {{ $user->phone_number }}
                                </a>
                            @else
                                <span class="text-gray-900">
                                    {{ $user->phone_number ?? '-' }}
                                </span>
                            @endif
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Date of Birth</p>
                        <p class="mt-1 text-base font-semibold text-gray-900">
                            {{ $user->date_of_birth ? $user->date_of_birth->format('d M Y') : '-' }}
                        </p>
                    </div>

                    <div>
                        <p class="text-sm text-gray-500">Join Date</p>
                        <p class="mt-1 text-base font-semibold text-gray-900">
                            {{ $user->join_date ? $user->join_date->format('d M Y') : '-' }}
                        </p>
                    </div>

                    <div class="md:col-span-2">
                        <p class="text-sm text-gray-500">Kelurahan</p>
                        <p class="mt-1 text-base font-semibold text-gray-900">
                            {{ $user->city_of_domicile ?? '-' }}
                        </p>
                    </div>

                    @php
                        $authUser = request()->user();
                    @endphp

                    @if ($user->is_secondary_account)
                        <div class="md:col-span-2 rounded-xl border border-blue-100 bg-blue-50/60 p-4">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <p class="text-sm font-semibold text-gray-900">Primary Account</p>
                                        <span class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-semibold text-blue-700">
                                            Secondary Account
                                        </span>
                                    </div>

                                    @if ($user->primaryAccount)
                                        <p class="mt-2 text-base font-semibold text-gray-900">
                                            {{ $user->primaryAccount->name }}
                                        </p>
                                        <p class="mt-0.5 text-sm text-gray-600">
                                            {{ $user->primaryAccount->email }}
                                            @if ($user->primaryAccount->getRoleNames()->isNotEmpty())
                                                <span aria-hidden="true">&middot;</span>
                                                {{ $user->primaryAccount->getRoleNames()->join(', ') }}
                                            @endif
                                        </p>
                                    @else
                                        <p class="mt-2 text-sm font-medium text-amber-700">
                                            Primary account tidak tersedia.
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @elseif ($secondaryAccounts->isNotEmpty())
                        <section class="md:col-span-2 rounded-xl border border-blue-100 bg-blue-50/60 p-4"
                            aria-labelledby="secondary-accounts-title">
                            <h3 id="secondary-accounts-title" class="text-sm font-semibold text-gray-900">Secondary Accounts</h3>

                            <ul role="list" class="mt-2 divide-y divide-blue-100">
                                @foreach ($secondaryAccounts as $secondaryAccount)
                                    <li class="py-3 first:pt-0 last:pb-0 break-words">
                                        <p class="text-base font-semibold text-gray-900">{{ $secondaryAccount->name }}</p>
                                        <p class="mt-0.5 text-sm text-gray-600">
                                            {{ $secondaryAccount->email }}
                                            @if ($secondaryAccount->roles->isNotEmpty())
                                                <span aria-hidden="true">&middot;</span>
                                                {{ $secondaryAccount->getRoleNames()->join(', ') }}
                                            @endif
                                        </p>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif


                    <div class="md:col-span-2 rounded-xl border bg-gray-50 p-4">
                        <p class="text-sm font-semibold text-gray-900">Health Manager</p>

                        <div class="mt-3 grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <p class="text-sm text-gray-500">HM Name</p>
                                <p class="mt-1 text-base font-semibold text-gray-900">
                                    {{ $hmUser?->name ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-sm text-gray-500">HM Phone Number</p>
                                <p class="mt-1 text-base font-semibold text-gray-900">
                                <p class="mt-1 text-base font-semibold">
                                    @if ($hmUser && $hmUser->whatsapp_url)
                                        <a href="{{ $user->whatsapp_url }}" target="_blank"
                                            class="text-blue-600 hover:underline">
                                            {{ $hmUser->phone_number }}
                                        </a>
                                    @else
                                        <span class="text-gray-900">
                                            {{ $hmUser->phone_number ?? '-' }}
                                        </span>
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-6 border-t pt-6">
                    <h2 class="text-lg font-semibold text-gray-900">System</h2>

                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-sm text-gray-500">Created At</p>
                            <p class="mt-1 text-base font-semibold text-gray-900">
                                {{ $user->created_at?->format('d M Y H:i') ?? '-' }}
                            </p>
                        </div>

                        <div>
                            <p class="text-sm text-gray-500">Last Login</p>
                            <p class="mt-1 text-base font-semibold text-gray-900">
                                {{ $user->last_login_at?->format('d M Y H:i') ?? '-' }}
                            </p>
                        </div>
                    </div>
                </div>

                {{-- <div class="mt-6 border-t pt-6">
                    <h2 class="text-lg font-semibold text-gray-900">Hierarchy</h2>
                    <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-sm text-gray-500">Referrer / Parent</p>
                            <p class="mt-1 text-base font-semibold text-gray-900">
                                {{ $parentUser?->name ?? '-' }}
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500">Direct Reports</p>
                            <p class="mt-1 text-base font-semibold text-gray-900">
                                {{ $childrenCount ?? 0 }}
                            </p>
                        </div>
                    </div>
                </div> --}}
            </div>
        </div>
    </div>

    {{-- Partner Tree --}}
    <div class="mt-6">
        <div class="rounded-2xl bg-white shadow-sm border p-6">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Partner Tree</h2>
                    <p class="mt-1 text-sm text-gray-500">Semua partner dari user ini.</p>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" id="treeZoomOut"
                        class="rounded-lg border px-3 py-1 text-sm font-semibold hover:bg-gray-50">−</button>

                    <button type="button" id="treeZoomReset"
                        class="rounded-lg border px-3 py-1 text-sm font-semibold hover:bg-gray-50">Reset</button>

                    <button type="button" id="treeZoomIn"
                        class="rounded-lg border px-3 py-1 text-sm font-semibold hover:bg-gray-50">+</button>

                    <div class="ml-2 text-xs text-gray-500">
                        Total: {{ $childrenCount ?? 0 }} direct report
                    </div>
                </div>
            </div>

            @php
                $hasAnyDownline = !empty($downlineTree['children'] ?? []);
            @endphp

            @if (!$hasAnyDownline)
                <p class="mt-4 text-sm text-gray-500">Belum ada partner.</p>
            @else
                {{-- outer: scroll horizontal/vertical --}}
                <div id="treeScroll" class="mt-5 overflow-auto">
                    {{-- inner: area yang di-scale --}}
                    <div id="treeScale" class="inline-block min-w-full px-10 py-6 origin-top"
                        style="transform: scale(0.85);">
                        @include('users.partials.downline-node', ['node' => $downlineTree])
                    </div>
                </div>

                <p class="mt-2 text-xs text-gray-500">
                    Tips: scroll jika tree lebar. (Ctrl + scroll untuk zoom)
                </p>

                <script>
                    (function() {
                        const scaleEl = document.getElementById('treeScale');
                        const scrollEl = document.getElementById('treeScroll');

                        let scale = 0.85; // default zoom-out biar muat
                        const MIN = 0.4;
                        const MAX = 1.2;
                        const STEP = 0.1;

                        const apply = () => {
                            scaleEl.style.transform = `scale(${scale})`;
                        };

                        document.getElementById('treeZoomIn').addEventListener('click', () => {
                            scale = Math.min(MAX, +(scale + STEP).toFixed(2));
                            apply();
                        });

                        document.getElementById('treeZoomOut').addEventListener('click', () => {
                            scale = Math.max(MIN, +(scale - STEP).toFixed(2));
                            apply();
                        });

                        document.getElementById('treeZoomReset').addEventListener('click', () => {
                            scale = 0.85;
                            apply();
                            scrollEl.scrollTop = 0;
                            scrollEl.scrollLeft = 0;
                        });

                        // Ctrl/Cmd + scroll untuk zoom
                        scrollEl.addEventListener('wheel', (e) => {
                            if (!(e.ctrlKey || e.metaKey)) return;
                            e.preventDefault();

                            const dir = e.deltaY > 0 ? -1 : 1; // scroll up => zoom in
                            scale = Math.min(MAX, Math.max(MIN, +(scale + dir * 0.05).toFixed(2)));
                            apply();
                        }, {
                            passive: false
                        });
                    })();
                </script>
            @endif
        </div>
    </div>

</x-dashboard-layout>
