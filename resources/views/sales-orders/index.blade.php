<x-dashboard-layout>
    <div class="flex items-start justify-between gap-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Penjualan</h1>
            <p class="text-sm text-gray-500">Kelola daftar penjualan.</p>
        </div>

        <div class="flex flex-wrap items-center justify-end gap-2">
            @hasanyrole('Head Admin|Admin|Health Manager')
                <a href="{{ route('sales-orders.export-pdf', request()->query()) }}" target="_blank"
                    class="inline-flex items-center gap-2 rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-red-700">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-7.5A2.25 2.25 0 0017.25 4.5h-10.5A2.25 2.25 0 004.5 6.75v10.5A2.25 2.25 0 006.75 19.5h6.75m0 0l6-6m-6 6v-4.5a1.5 1.5 0 011.5-1.5H19.5" />
                    </svg>
                    PDF
                </a>
                <a href="{{ route('sales-orders.export', request()->query()) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-green-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-700">
                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5 M7.5 12l4.5 4.5m0 0L16.5 12m-4.5 4.5V3" />
                    </svg>
                    Excel
                </a>
            @endhasanyrole

            @role('Admin|Head Admin')
                <a href="{{ route('sales-orders.create') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    <span>+ Buat Penjualan</span>
                </a>
            @endrole
        </div>
    </div>

    {{-- Table Card --}}
    <div class="mt-6 overflow-hidden rounded-2xl border bg-white">
        {{-- Topbar (Filter style like Products) --}}
        <div x-data
            class="flex flex-col gap-3 border-b px-4 py-4 md:flex-row md:items-center md:justify-between">
            @php
                $activeFilterCount = collect(['from', 'to', 'date_filter_by', 'health_manager_id', 'customer_type', 'status', 'guarantee_letter'])
                    ->filter(fn($key) => $key === 'date_filter_by'
                        ? request()->filled($key) && request($key) !== 'key_in_at'
                        : request()->filled($key))
                    ->count();
            @endphp

            <form method="GET" class="flex w-full max-w-xl items-center gap-2">
                @foreach (request()->except(['search', 'page']) as $key => $value)
                    @if (is_array($value))
                        @foreach ($value as $item)
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach

                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Cari Order Number / Customer / Sales..."
                    class="w-full rounded-xl border-gray-200 focus:border-blue-500 focus:ring-blue-500" />

                <button type="submit"
                    class="shrink-0 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cari
                </button>

                <button type="button" x-ref="filterButton" @click="$refs.filterDialog.showModal()"
                    aria-haspopup="dialog" aria-controls="sales-order-filter-dialog"
                    class="relative shrink-0 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Filter
                    @if ($activeFilterCount > 0)
                        <span
                            class="ml-2 rounded-full bg-blue-600 px-2 py-0.5 text-xs font-semibold text-white">{{ $activeFilterCount }}</span>
                    @endif
                </button>

                @if (request()->hasAny(['search', 'from', 'to', 'date_filter_by', 'health_manager_id', 'customer_type', 'status', 'guarantee_letter']))
                    <a href="{{ route('sales-orders.index', request()->except(['search', 'from', 'to', 'date_filter_by', 'health_manager_id', 'customer_type', 'status', 'guarantee_letter', 'page'])) }}"
                        class="shrink-0 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </form>

            <div class="text-sm text-gray-500">
                Total: <span class="font-semibold text-gray-700">{{ $salesOrders->total() }}</span>
            </div>

            <dialog id="sales-order-filter-dialog" x-ref="filterDialog" aria-labelledby="sales-order-filter-title"
                @click.self="$el.close()" @close="$refs.filterButton.focus()"
                class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-hidden rounded-2xl bg-white p-0 shadow-xl backdrop:bg-black/40 open:flex">
                <div class="flex min-h-0 w-full flex-col">
                    <div class="flex shrink-0 items-center justify-between border-b px-5 py-4">
                        <h2 id="sales-order-filter-title" class="text-base font-semibold text-gray-900">Filter Penjualan</h2>
                        <button type="button" @click="$refs.filterDialog.close()" aria-label="Tutup filter" autofocus
                            class="rounded-lg px-2 py-1 text-xl leading-none text-gray-500 hover:bg-gray-100">&times;</button>
                    </div>

                    <form method="GET" class="mobile-modal-scroll min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-5">
                        @foreach (request()->except(['from', 'to', 'date_filter_by', 'health_manager_id', 'customer_type', 'status', 'guarantee_letter', 'page']) as $key => $value)
                            @if (is_array($value))
                                @foreach ($value as $item)
                                    <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                                @endforeach
                            @else
                                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                            @endif
                        @endforeach

                        <div>
                            <label for="date_filter_by" class="mb-1 block text-sm font-medium text-gray-700">Filter Tanggal</label>
                            <select name="date_filter_by" id="date_filter_by"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                @foreach ($dateFilterOptions as $value => $label)
                                    <option value="{{ $value }}" @selected($dateFilterBy === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label for="from" class="mb-1 block text-sm font-medium text-gray-700">From</label>
                                <input type="date" name="from" id="from" value="{{ request('from') }}"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>

                            <div>
                                <label for="to" class="mb-1 block text-sm font-medium text-gray-700">To</label>
                                <input type="date" name="to" id="to" value="{{ request('to') }}"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            </div>
                        </div>

                        @if ($canFilterHealthManager)
                            <div>
                                <label for="health_manager_id" class="mb-1 block text-sm font-medium text-gray-700">Health Manager</label>
                                <select name="health_manager_id" id="health_manager_id"
                                    class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                    <option value="">Semua Health Manager</option>
                                    @foreach ($healthManagerOptions as $hm)
                                        <option value="{{ $hm['id'] }}" @selected((int) request('health_manager_id') === $hm['id'])>
                                            {{ $hm['label'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div>
                            <label for="customer_type" class="mb-1 block text-sm font-medium text-gray-700">Jenis Customer</label>
                            <select name="customer_type" id="customer_type"
                                class="w-full rounded-xl border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Semua jenis customer</option>
                                @foreach ($customerTypes as $type)
                                    <option value="{{ $type }}" @selected(request('customer_type') === $type)>
                                        {{ ucfirst($type) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="mb-2 block text-sm font-medium text-gray-700">Status</div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($statuses as $status)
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

                        <label class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-3 text-sm text-gray-700 hover:bg-gray-50">
                            <input type="checkbox" name="guarantee_letter" value="1"
                                @checked(request()->boolean('guarantee_letter'))
                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>Tampilkan hanya penjualan dengan Guarantee Letter</span>
                        </label>

                        <div class="flex items-center justify-end gap-2 border-t pt-4">
                            <a href="{{ route('sales-orders.index', request()->except(['from', 'to', 'date_filter_by', 'health_manager_id', 'customer_type', 'status', 'guarantee_letter', 'page'])) }}"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Clear Filter
                            </a>
                            <button type="submit"
                                class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                Apply Filter
                            </button>
                        </div>
                    </form>
                </div>
            </dialog>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3 text-left">Order Number</th>
                        <th class="px-4 py-3 text-left">Sales</th>
                        <th class="px-4 py-3 text-left">Customer</th>
                        <th class="px-4 py-3 text-left">Key In</th>
                        <th class="px-4 py-3 text-left">Recurring</th>
                        <th class="px-4 py-3 text-left">Guarantee Letter</th>
                        <th class="px-4 py-3 text-left">CCP</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-center">Total Qty</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y">
                    @forelse($salesOrders as $so)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 font-medium text-gray-900">
                                {{ $so->order_no }}
                            </td>

                            <td class="px-4 py-3">{{ $so->salesUser?->name ?? '-' }}</td>

                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900">{{ $so->customer?->full_name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">{{ $so->customer?->phone_number ?? '' }}</div>
                            </td>

                            <td class="px-4 py-3">
                                {{ $so->key_in_at ? $so->key_in_at->format('d M Y') : '-' }}
                            </td>

                            <td class="px-4 py-3">
                                @if ($so->is_recurring)
                                    <span
                                        class="rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">Yes</span>
                                @else
                                    <span
                                        class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">No</span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                @if ($so->guarantee_letter)
                                    <span class="rounded-full bg-blue-50 px-2 py-1 text-xs font-semibold text-blue-700">Yes</span>
                                @else
                                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">No</span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <span class="rounded-full bg-gray-100 px-2 py-1 text-xs font-semibold text-gray-700">
                                    {{ $so->ccp_status ?? '-' }}
                                </span>
                            </td>

                            @php
                                $status = $so->status;

                                $statusClasses = match ($status) {
                                    'dibatalkan', 'gagal penelponan' => 'bg-red-100 text-red-700',
                                    'ditunda', 'tinjau ulang' => 'bg-yellow-100 text-yellow-700',
                                    'selesai' => 'bg-green-100 text-green-700',
                                    'menunggu verifikasi', 'dijadwalkan' => 'bg-gray-100 text-gray-700',
                                    default => 'bg-gray-100 text-gray-700',
                                };
                            @endphp

                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $statusClasses }}">
                                    {{ $status ? ucwords($status) : '-' }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-center">
                                <span class="font-semibold text-gray-900">
                                    {{ (int) $so->total_item_units }}
                                </span>
                            </td>

                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    {{-- Detail --}}
                                    <a href="{{ route('sales-orders.show', $so) }}"
                                        class="inline-flex items-center justify-center h-9 w-9 rounded-lg border
                                            text-gray-600 hover:bg-blue-50 hover:text-blue-600"
                                        title="Detail">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5
                                                    c4.478 0 8.268 2.943 9.542 7
                                                    -1.274 4.057-5.064 7-9.542 7
                                                    -4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>

                                    {{-- Edit --}}
                                    @role('Admin|Head Admin')
                                        <a href="{{ route('sales-orders.edit', $so) }}"
                                            class="inline-flex items-center justify-center h-9 w-9 rounded-lg border
                                            text-gray-600 hover:bg-yellow-50 hover:text-yellow-600"
                                            title="Edit">
                                            {{-- icon pencil --}}
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5" />
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                    d="M18.5 2.5a2.121 2.121 0 113 3L12 15l-4 1 1-4 9.5-9.5z" />
                                            </svg>
                                        </a>
                                    @endrole
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="px-4 py-10 text-center text-gray-500">
                                Belum ada penjualan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="border-t px-4 py-3">
            {{ $salesOrders->links() }}
        </div>
    </div>

</x-dashboard-layout>
