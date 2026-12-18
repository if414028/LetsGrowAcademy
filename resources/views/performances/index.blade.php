<x-dashboard-layout>
    <script>
        window.performanceMemberOptions = @json($memberOptions ?? []);
    </script>
    <div x-data="teamSheet" data-performance-page>
        @if (session('success'))
            <div class="mb-4 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif
        <div class="performance-page-header flex flex-col gap-6 border-b border-slate-200 pb-8 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h1 class="max-w-5xl text-[clamp(2.75rem,4.2vw,4.75rem)] font-black leading-[0.98] tracking-[-0.055em] text-slate-950">My Performance</h1>
                <p class="mt-2 text-sm text-gray-500 sm:text-base">Pantau kinerja tim penjualan.</p>

                @hasrole('Head Admin')
                    <form method="POST" action="{{ route('performance.cutoff.update') }}"
                        class="mt-4 flex flex-wrap gap-3 items-end">
                        @csrf
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Start Closing Date</label>
                            <input type="date" name="cutoff_start" value="{{ $from }}"
                                class="w-44 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">End Closing Date</label>
                            <input type="date" name="cutoff_end" value="{{ $to }}"
                                class="w-44 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm" />
                        </div>

                        <button type="submit"
                            class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                            Save Closing Date
                        </button>
                    </form>
                @else
                    <div class="mt-4 flex flex-wrap gap-3 items-end">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Start Closing Date</label>
                            <input type="date" value="{{ $from }}" disabled
                                class="w-44 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600" />
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">End Closing Date</label>
                            <input type="date" value="{{ $to }}" disabled
                                class="w-44 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600" />
                        </div>
                    </div>
                @endhasrole
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:justify-end">
                <a href="{{ route('performance.export-new-format', request()->query()) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-800 px-4 py-2 text-sm font-semibold text-white shadow-sm
               hover:bg-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M9 17.25v1.5A2.25 2.25 0 0011.25 21h1.5A2.25 2.25 0 0015 18.75v-1.5m-6 0h6m-6 0H6.75A2.25 2.25 0 014.5 15V5.25A2.25 2.25 0 016.75 3h10.5a2.25 2.25 0 012.25 2.25V15a2.25 2.25 0 01-2.25 2.25H15" />
                    </svg>

                    Export New Format
                </a>

                <a href="{{ route('performance.export-pdf', request()->query()) }}" target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm
               hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M19.5 14.25v-7.5A2.25 2.25 0 0017.25 4.5h-10.5A2.25 2.25 0 004.5 6.75v10.5A2.25 2.25 0 006.75 19.5h6.75m0 0l6-6m-6 6v-4.5a1.5 1.5 0 011.5-1.5H19.5" />
                    </svg>

                    PDF
                </a>

                <a href="{{ route('performance.export', request()->query()) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm
               hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2">

                    {{-- Download Icon --}}
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5
                   M7.5 12l4.5 4.5m0 0L16.5 12m-4.5 4.5V3" />
                    </svg>

                    Excel
                </a>
            </div>
        </div>

        {{-- Blue Card --}}
        <div class="mt-6 rounded-2xl bg-gradient-to-r from-blue-600 to-blue-500 p-6 text-white shadow-sm">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div class="flex items-center gap-4">
                    <div class="h-12 w-12 rounded-2xl bg-white/20 flex items-center justify-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a4 4 0 00-4-4h-1m-4 6H2v-2a4 4 0 014-4h1m6-4a4 4 0 11-8 0 4 4 0 018 0zm6 4a4 4 0 10-8 0 4 4 0 008 0z" />
                        </svg>
                    </div>
                    <div>
                        <div class="text-sm text-white/80">Direct Reports</div>
                        <div class="text-3xl font-bold leading-tight">{{ $teamMemberCount }}</div>
                    </div>
                </div>

                @hasanyrole('Health Planner')
                    <div class="text-right">
                        <div class="text-sm text-white/80">Total Net Sales Saya</div>
                        <div class="text-3xl font-bold leading-tight">{{ $myTotalUnits }}</div>
                    </div>
                @endhasanyrole
            </div>
        </div>

        {{-- Summary Cards --}}
        <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            {{-- Total Key-In --}}
            <div class="rounded-2xl border border-gray-300 bg-gray-50 p-5 shadow-sm">
                <div class="text-xs font-semibold text-gray-600 uppercase tracking-wider">
                    Total Key-In
                </div>
                <div class="mt-2 text-3xl font-bold text-gray-800">
                    {{ (int) ($summary->total_key_in ?? 0) }}
                </div>
                <div class="mt-1 text-sm text-gray-500">
                    Total keseluruhan SO
                </div>
            </div>

            <div class="rounded-2xl border border-blue-200 bg-blue-50 p-5 shadow-sm">
                <div class="text-xs font-semibold text-blue-700 uppercase tracking-wider">
                    Total Recurring
                </div>
                <div class="mt-2 text-3xl font-bold text-blue-900">
                    {{ (int) ($summary->total_recurring ?? 0) }}
                </div>
                <div class="mt-1 text-sm text-blue-600">
                    Status: menunggu verifikasi
                </div>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                <div class="text-xs font-semibold text-amber-700 uppercase tracking-wider">
                    Menunggu Jadwal
                </div>
                <div class="mt-2 text-3xl font-bold text-amber-900">
                    {{ (int) ($summary->menunggu_jadwal ?? 0) }}
                </div>
                <div class="mt-1 text-sm text-amber-600">
                    Status: menunggu jadwal
                </div>
            </div>


            <div class="rounded-2xl border border-yellow-200 bg-yellow-50 p-5 shadow-sm">
                <div class="text-xs font-semibold text-yellow-700 uppercase tracking-wider">
                    Dijadwalkan
                </div>
                <div class="mt-2 text-3xl font-bold text-yellow-900">
                    {{ (int) ($summary->dijadwalkan ?? 0) }}
                </div>
                <div class="mt-1 text-sm text-yellow-600">
                    Status: dijadwalkan
                </div>
            </div>

            <div class="rounded-2xl border border-purple-200 bg-purple-50 p-5 shadow-sm">
                <div class="text-xs font-semibold text-purple-700 uppercase tracking-wider">
                    Pending
                </div>
                <div class="mt-2 text-3xl font-bold text-purple-900">
                    {{ (int) ($summary->pending ?? 0) }}
                </div>
                <div class="mt-1 text-sm text-purple-600">
                    Status: ditunda / gagal penelponan / tinjau ulang
                </div>
            </div>

            <div class="rounded-2xl border border-green-200 bg-green-50 p-5 shadow-sm">
                <div class="text-xs font-semibold text-green-700 uppercase tracking-wider">
                    Total NS
                </div>
                <div class="mt-2 text-3xl font-bold text-green-900">
                    {{ (int) ($summary->total_sudah_install ?? 0) }}
                </div>
                <div class="mt-1 text-sm text-green-600">
                    Status: selesai
                </div>
            </div>
        </div>


        {{-- Table --}}
        {{-- Table (Excel-like Sheet) --}}
        <div class="mt-6 rounded-2xl border bg-white shadow-sm" x-data>
            <div class="relative flex items-center justify-between gap-4 p-5 flex-wrap">
                <div>
                    <h2 class="text-lg font-semibold text-gray-900">Team Sheet</h2>
                    @if (!empty($selectedStatuses))
                        <div class="mt-1 text-sm text-gray-500">
                            Status: {{ collect($selectedStatuses)->map(fn($status) => ucwords($status))->implode(', ') }}
                        </div>
                    @endif
                </div>

                @php
                    $activeFilterCount = collect(['from', 'to', 'member_id', 'status', 'sales_type', 'product_sales_type', 'recurring_status'])
                        ->filter(fn($key) => request()->filled($key))
                        ->count();
                @endphp

                <button type="button" x-ref="filterButton" @click="$refs.filterDialog.showModal()"
                    aria-haspopup="dialog" aria-controls="team-sheet-filter-dialog"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                        stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0m-9.75 0h9.75" />
                    </svg>
                    Filter
                    @if ($activeFilterCount > 0)
                        <span class="rounded-full bg-blue-600 px-2 py-0.5 text-xs font-semibold text-white">
                            {{ $activeFilterCount }}
                        </span>
                    @endif
                </button>
            </div>

            <dialog id="team-sheet-filter-dialog" x-ref="filterDialog" aria-labelledby="team-sheet-filter-title"
                @click.self="$el.close()" @close="$refs.filterButton.focus()"
                class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl bg-white p-0 shadow-xl backdrop:bg-black/40 open:flex">
                <div class="flex min-h-0 w-full flex-col">
                    <div class="flex shrink-0 items-center justify-between border-b px-5 py-4">
                        <h2 id="team-sheet-filter-title" class="text-base font-semibold text-gray-900">Filter Team Sheet</h2>
                        <button type="button" @click="$refs.filterDialog.close()" aria-label="Tutup filter" autofocus
                            class="rounded-lg px-2 py-1 text-xl leading-none text-gray-500 hover:bg-gray-100">&times;</button>
                    </div>

                    <form method="GET" class="mobile-modal-scroll min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-5">
                        @foreach (request()->except(['from', 'to', 'member_id', 'status', 'sales_type', 'product_sales_type', 'recurring_status', 'page']) as $key => $value)
                            @if (is_array($value))
                                @foreach ($value as $item)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">From</label>
                                <input type="date" name="from" value="{{ $from }}"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label class="mb-1 block text-sm font-medium text-gray-700">To</label>
                                <input type="date" name="to" value="{{ $to }}"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        <div x-data="memberSelect(window.performanceMemberOptions, @js($memberId ?? null), @js($memberLabel ?? ''))">
                            <label class="mb-1 block text-sm font-medium text-gray-700">Partner</label>
                            <input type="hidden" name="member_id" :value="selectedId">

                            <div class="relative">
                                <input type="text" x-model="query" @focus="open = true" @click="open = true"
                                    @input="open = true" @keydown.escape="open = false" placeholder="Pilih partner..."
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">

                                <div x-show="open" x-cloak @click.outside="open = false"
                                    class="absolute z-[9999] mt-2 max-h-56 w-full overflow-auto rounded-xl border border-gray-200 bg-white shadow-lg">
                                    <template x-for="m in filtered()" :key="m.id">
                                        <button type="button" class="w-full px-3 py-2 text-left text-sm hover:bg-gray-50"
                                            @click="choose(m)">
                                            <span x-text="m.label"></span>
                                        </button>
                                    </template>

                                    <div x-show="filtered().length === 0" class="px-3 py-2 text-sm text-gray-500">
                                        Tidak ada hasil.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="sales_type" class="mb-1 block text-sm font-medium text-gray-700">Jenis Penjualan</label>
                                <select name="sales_type" id="sales_type"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Semua</option>
                                    <option value="individu" @selected(($salesType ?? null) === 'individu')>Individu</option>
                                    <option value="corporate" @selected(($salesType ?? null) === 'corporate')>Corporate</option>
                                </select>
                            </div>

                            <div>
                                <label for="product_sales_type" class="mb-1 block text-sm font-medium text-gray-700">Jenis Penjualan Produk</label>
                                <select name="product_sales_type" id="product_sales_type"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Semua</option>
                                    <option value="regular" @selected(($productSalesType ?? null) === 'regular')>Satuan</option>
                                    <option value="bundle" @selected(($productSalesType ?? null) === 'bundle')>Bundling</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="recurring_status" class="mb-1 block text-sm font-medium text-gray-700">
                                Status Recurring
                            </label>
                            <select name="recurring_status" id="recurring_status"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Semua Key-In</option>
                                <option value="not_recurring" @selected(($recurringStatus ?? null) === 'not_recurring')>
                                    Key-In Belum Recurring
                                </option>
                                <option value="recurring" @selected(($recurringStatus ?? null) === 'recurring')>
                                    Key-In Sudah Recurring
                                </option>
                            </select>
                        </div>

                        <div>
                            <div class="mb-2 block text-sm font-medium text-gray-700">Status Team Sheet</div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($statusOptions as $status)
                                    <label
                                        class="flex items-center gap-2 rounded-xl border border-gray-200 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                        <input type="checkbox" name="status[]" value="{{ $status }}"
                                            @checked(in_array($status, $selectedStatuses ?? [], true))
                                            class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <span>{{ ucwords($status) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t pt-4">
                            <a href="{{ route('performance.index') }}"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Reset
                            </a>
                            <button type="submit"
                                class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left">
                    <thead
                        class="border-t border-b bg-blue-50 text-xs font-semibold uppercase tracking-wider text-blue-900">
                        <tr>
                            <th class="px-4 py-3 w-[240px]">Nama HP</th>
                            <th class="px-4 py-3 w-[320px]">Nama Customer</th>
                            <th class="px-4 py-3">Tanggal Key-in</th>
                            <th class="px-4 py-3">Old Case</th>
                            <th class="px-4 py-3">CCP Disetujui</th>
                            <th class="px-4 py-3">Key-in</th>
                            <th class="px-4 py-3">Install/NS</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tanggal Instalasi</th>
                            <th class="px-4 py-3 w-[280px]">Remarks</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y">
                        @php
                            $fmt = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('d-M') : '-';
                        @endphp

                        @forelse(($teamSheetRows ?? collect()) as $hpName => $rows)
                            @php $rowspan = $rows->count(); @endphp

                            @foreach ($rows as $i => $r)
                                <tr class="hover:bg-gray-50">
                                    {{-- Nama HP (rowspan) --}}
                                    @if ($i === 0)
                                        <td class="px-4 py-3 text-sm font-semibold text-gray-900 align-top"
                                            rowspan="{{ $rowspan }}">
                                            {{ $hpName }}
                                        </td>
                                    @endif

                                    <td class="px-4 py-3 text-sm text-gray-900">{{ $r->customer_name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $fmt($r->key_in_at) }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        @if (($r->is_carry_over ?? 0) == 1)
                                            <span
                                                class="inline-flex items-center rounded-full bg-orange-50 px-2 py-1 text-xs font-semibold text-orange-700">
                                                Old Case
                                            </span>
                                        @else
                                            <span class="text-gray-400 text-xs">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ $r->ccp_approved_at ? $fmt($r->ccp_approved_at) : '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">
                                        {{ (int) $r->ns_units }}NS
                                    </td>

                                    {{-- Install/NS --}}
                                    <td class="px-4 py-3 text-sm">
                                        @if (($r->status ?? '') === 'selesai')
                                            <span
                                                class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">
                                                OK
                                            </span>
                                        @else
                                            <span class="text-gray-500">-</span>
                                        @endif
                                    </td>

                                    @php
                                        $status = $r->status;
                                        $statusClasses = match ($status) {
                                            'dibatalkan', 'gagal penelponan' => 'bg-red-100 text-red-700',
                                            'ditunda', 'tinjau ulang' => 'bg-yellow-100 text-yellow-700',
                                            'selesai' => 'bg-green-100 text-green-700',
                                            'menunggu verifikasi', 'dijadwalkan' => 'bg-gray-100 text-gray-700',
                                            default => 'bg-gray-100 text-gray-700',
                                        };
                                    @endphp

                                    <td class="px-4 py-3 text-sm">
                                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $statusClasses }}">
                                            {{ $status ?? '-' }}
                                        </span>
                                    </td>

                                    {{-- Tanggal Instalasi --}}
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ $fmt($r->install_date) }}
                                    </td>

                                    {{-- Remarks (simple derived; kamu bisa ganti sesuai field yang ada) --}}
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ $r->remarks ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="10" class="px-6 py-10 text-center text-sm text-gray-500">
                                    Tidak ada data.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if (auth()->user()->hasRole('Health Planner') && !empty($roadToHm))
            <div class="mt-6 rounded-2xl border bg-white shadow-sm">
                <div class="flex items-center justify-between gap-4 border-b px-5 py-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Road to HM</h2>
                        <p class="text-sm text-gray-500">
                            Evaluasi 4 bulan berjalan untuk melihat progress menuju HM.
                        </p>
                    </div>
                </div>

                <div class="p-5">
                    <div class="overflow-x-auto">
                        <table class="min-w-full border-separate border-spacing-0 text-sm">
                            <thead>
                                <tr>
                                    <th rowspan="2"
                                        class="sticky left-0 z-10 border-b border-r bg-white px-4 py-3 text-left font-semibold text-gray-900">
                                        List
                                    </th>

                                    @foreach ($roadToHm['months'] as $month)
                                        <th colspan="2"
                                            class="border-b border-r bg-gray-50 px-4 py-3 text-center text-sm font-semibold text-gray-900">
                                            {{ $month['label'] }}
                                        </th>
                                    @endforeach

                                    <th rowspan="2"
                                        class="border-b bg-gray-100 px-6 py-3 text-center font-semibold text-gray-500">
                                        {{ $roadToHm['month5'] }}
                                    </th>
                                </tr>
                                <tr>
                                    @foreach ($roadToHm['months'] as $month)
                                        <th
                                            class="border-b bg-gray-50 px-3 py-2 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Ach
                                        </th>
                                        <th
                                            class="border-b border-r bg-gray-50 px-3 py-2 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Shrt
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                @foreach ($roadToHm['rows'] as $row)
                                    <tr class="hover:bg-gray-50/50">
                                        <td
                                            class="sticky left-0 z-10 border-r bg-white px-4 py-3 font-medium text-gray-900">
                                            {{ $row['label'] }}
                                        </td>

                                        @foreach ($roadToHm['months'] as $month)
                                            @php
                                                $cell = $row['months'][$month['key']] ?? ['ach' => 0, 'shrt' => 0];
                                            @endphp

                                            <td @class([
                                                'px-3 py-3 text-center',
                                                'bg-green-50 text-green-800 font-semibold' => $cell['is_green'] ?? false,
                                                'text-gray-900' => !($cell['is_green'] ?? false),
                                            ])>
                                                {{ (int) $cell['ach'] }}
                                            </td>

                                            <td @class([
                                                'border-r px-3 py-3 text-center',
                                                'bg-green-50 text-green-800 font-semibold' => $cell['is_green'] ?? false,
                                                'text-gray-500' => !($cell['is_green'] ?? false),
                                            ])>
                                                {{ (int) $cell['shrt'] }}
                                            </td>
                                        @endforeach

                                        @if ($loop->first)
                                            <td rowspan="{{ count($roadToHm['rows']) }}" @class([
                                                'px-6 py-3 text-center text-sm font-semibold align-middle',
                                                'bg-green-50 text-green-700' => $roadToHm['congrats_green'] ?? false,
                                                'bg-gray-100 text-gray-500' => !($roadToHm['congrats_green'] ?? false),
                                            ])>
                                                Congrats You Are a HM
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-600">
                        <div>Target Personal: <span class="font-semibold text-gray-900">3 NS</span></div>
                        <div>Target Team: <span class="font-semibold text-gray-900">30 NS</span></div>
                        <div>Target Active HP: <span class="font-semibold text-gray-900">5 orang</span></div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Bottom Sheet --}}
        <template x-teleport="body">
            <div x-show="sheetOpen" x-cloak class="fixed inset-0 z-50" @keydown.escape.window="if (sheetOpen) closeSheet()">
                {{-- overlay --}}
                <div class="absolute inset-0 bg-black/50" @click="closeSheet()"
                    x-transition:enter="transition-opacity ease-out duration-300" x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-in duration-200"
                    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

                {{-- panel --}}
                <div x-show="sheetOpen" x-ref="sheet" @click.stop
                    class="absolute inset-x-0 bottom-0 bg-white rounded-t-2xl shadow-2xl border-t transform will-change-transform"
                    :style="`transform: translateY(${dragY}px);`"
                    :class="dragging ? '' : 'transition-transform duration-300 ease-out'">

                    {{-- ✅ HANDLE (drag ONLY here) --}}
                    <div class="pt-3 pb-2 cursor-grab active:cursor-grabbing select-none"
                        @mousedown.prevent.stop="dragStart($event)" @touchstart.prevent.stop="dragStart($event)">
                        <div class="mx-auto w-12 h-1.5 bg-gray-200 rounded-full"></div>
                    </div>

                    {{-- ✅ CONTENT (NOT draggable) --}}
                    <div class="p-6 max-h-[75vh] overflow-y-auto">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="text-lg font-semibold text-gray-900" x-text="detail.name ?? '-'"></div>
                                <div class="text-sm text-gray-500">Detailed performance breakdown</div>
                            </div>
                            <button class="p-2 rounded-lg hover:bg-gray-100" @click="closeSheet()" aria-label="Close">
                                ✕
                            </button>
                        </div>

                        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="rounded-2xl bg-blue-50 p-5">
                                <div class="text-sm text-gray-500">Total Units</div>
                                <div class="text-3xl font-bold text-gray-900"
                                    x-text="loading ? '…' : (detail.total_units ?? 0)"></div>
                            </div>
                        </div>

                        <div class="mt-6">
                            <div class="text-sm font-semibold text-gray-900">
                                Orders (<span x-text="detail.orders?.length ?? 0"></span>)
                            </div>

                            <div class="mt-3 overflow-x-auto border rounded-xl">
                                <table class="min-w-full text-left">
                                    <thead class="bg-gray-50 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        <tr>
                                            <th class="px-4 py-3">Order Number</th>
                                            <th class="px-4 py-3">Status</th>
                                            <th class="px-4 py-3">Key In</th>
                                            <th class="px-4 py-3">Install</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y text-sm">
                                        <template x-if="loading">
                                            <tr>
                                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">Loading...
                                                </td>
                                            </tr>
                                        </template>

                                        <template x-if="!loading && (detail.orders?.length ?? 0) === 0">
                                            <tr>
                                                <td colspan="4" class="px-4 py-6 text-center text-gray-500">No orders
                                                </td>
                                            </tr>
                                        </template>

                                        <template x-for="o in (detail.orders ?? [])" :key="o.id">
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 font-medium text-gray-900" x-text="o.order_no"></td>
                                                <td class="px-4 py-3 text-gray-700" x-text="o.status ?? '-'"></td>
                                                <td class="px-4 py-3 text-gray-700" x-text="o.key_in_at ?? '-'"></td>
                                                <td class="px-4 py-3 text-gray-700" x-text="o.install_date ?? '-'"></td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>


            </div>
        </template>
    </div>
</x-dashboard-layout>

<script>
    // ✅ GLOBAL FACTORY (dipakai langsung oleh x-data="memberSelect(...)")
    window.memberSelect = function(members, initialId, initialLabel) {
        return {
            open: false,
            members: members || [],
            selectedId: initialId || null,
            query: initialLabel || '',

            filtered() {
                const q = (this.query || '').toLowerCase().trim();
                if (!q) return this.members;
                return this.members.filter(m => (m.label || '').toLowerCase().includes(q));
            },

            choose(m) {
                this.selectedId = m.id;
                this.query = m.label;
                this.open = false;
            },
        };
    };
</script>
