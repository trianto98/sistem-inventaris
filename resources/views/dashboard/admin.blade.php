
@php
    $statistics = $dashboard['statistics'];
    $warehouseStocks = $dashboard['warehouseStocks'];
    $attention = $dashboard['attention'];
    $stockAlerts = $dashboard['stockAlerts'];

    $maxWarehouseQuantity = max(
        1,
        (int) $warehouseStocks->max('available_quantity')
    );

    $statCards = [
        [
            'key' => 'active_items',
            'label' => 'Jenis barang aktif',
            'value' => $statistics['active_items'],
            'description' => 'Barang dan kategori aktif',
            'tone' => 'blue',
        ],
        [
            'key' => 'available_quantity',
            'label' => 'Kuantitas tersedia',
            'value' => $statistics['available_quantity'],
            'description' => 'Agregat stok operasional',
            'tone' => 'teal',
        ],
        [
            'key' => 'pending_loans',
            'label' => 'Peminjaman pending',
            'value' => $attention['pending_loans'],
            'description' => 'Menunggu persetujuan',
            'tone' => 'amber',
        ],
        [
            'key' => 'pending_returns',
            'label' => 'Pengembalian pending',
            'value' => $attention['pending_returns'],
            'description' => 'Menunggu pemeriksaan',
            'tone' => 'purple',
        ],
        [
            'key' => 'pending_accounts',
            'label' => 'Registrasi pending',
            'value' => $attention['pending_accounts'],
            'description' => 'Menunggu aktivasi akun',
            'tone' => 'amber',
        ],
        [
            'key' => 'overdue_loans',
            'label' => 'Peminjaman terlambat',
            'value' => $attention['overdue_loans'],
            'description' => 'Melewati batas pengembalian',
            'tone' => 'red',
        ],
    ];

    $approvalRows = [
        'pending_accounts' => 'Registrasi akun',
        'pending_loans' => 'Pengajuan peminjaman',
        'pending_returns' => 'Pengajuan pengembalian',
    ];
@endphp

<div id="admin-dashboard" class="mt-8 space-y-8">

    {{-- Operational statistics --}}
    <section aria-labelledby="admin-statistics-heading">

        <div class="mb-4">

            <h2
                id="admin-statistics-heading"
                class="text-xl font-semibold text-app-text"
            >
                Ringkasan Operasional
            </h2>

            <p class="mt-1 text-sm text-app-muted">
                Pantau inventaris dan antrian persetujuan.
            </p>

        </div>

        <div class="grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-3">

            @foreach ($statCards as $stat)

                <x-ui.stat-card
                    :id="'admin-stat-' . $stat['key']"
                    :label="$stat['label']"
                    :value="$stat['value']"
                    :description="$stat['description']"
                    :tone="$stat['tone']"
                >

                    <x-slot:icon>

                        <svg
                            viewBox="0 0 24 24"
                            class="size-6"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >

                            @switch($stat['key'])

                                @case('active_items')
                                    <path d="m12 3 9 5v9l-9 5-9-5V8z"/>
                                    <path d="m3 8 9 5 9-5M12 13v9"/>
                                    @break

                                @case('available_quantity')
                                    <path d="m12 3 10 5-10 5L2 8z"/>
                                    <path d="m2 12 10 5 10-5"/>
                                    <path d="m2 16 10 5 10-5"/>
                                    @break

                                @case('pending_loans')
                                    <rect x="5" y="5" width="14" height="16" rx="2"/>
                                    <path d="M9 5V3h6v2M9 11h6M9 15h6"/>
                                    @break

                                @case('pending_returns')
                                    <path d="M9 5 3 11l6 6"/>
                                    <path d="M3 11h11a6 6 0 0 1 6 6"/>
                                    @break

                                @case('pending_accounts')
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
                                    <path d="M19 8v6m-3-3h6"/>
                                    @break

                                @default
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 2"/>
                            @endswitch

                        </svg>

                    </x-slot:icon>

                </x-ui.stat-card>

            @endforeach

        </div>

    </section>

    {{-- Warehouse and stock condition --}}
    <div class="grid min-w-0 gap-6 xl:grid-cols-2">

        <x-ui.card
            id="admin-warehouse-chart"
            title="Kuantitas tersedia per gudang"
            description="Ringkasan stok operasional berdasarkan lokasi."
        >

            @forelse ($warehouseStocks as $warehouse)

                @php
                    $quantity = (int) $warehouse->available_quantity;

                    $percentage = min(
                        100,
                        max(
                            0,
                            $quantity / $maxWarehouseQuantity * 100
                        )
                    );
                @endphp

                <div class="mb-5 last:mb-0">

                    <div class="mb-2 flex items-center
                                justify-between gap-3 text-sm">

                        <span class="min-w-0 wrap-break-word
                                     text-app-muted">
                            {{ $warehouse->name }}
                        </span>

                        <span class="shrink-0 font-semibold
                                     tabular-nums text-app-text">
                            {{ number_format($quantity, 0, ',', '.') }}
                        </span>

                    </div>

                    <div
                        class="h-2.5 overflow-hidden
                               rounded-full bg-slate-100"
                        aria-hidden="true"
                    >
                        <div
                            class="h-full rounded-full bg-brand-blue"
                            style="width: {{ $percentage }}%"
                        ></div>
                    </div>

                </div>

            @empty

                <x-ui.empty-state
                    title="Belum ada gudang aktif"
                    description="Ringkasan stok akan tampil ketika gudang tersedia."
                />

            @endforelse

            <p class="mt-5 border-t border-app-border
                      pt-4 text-xs leading-relaxed text-app-muted">
                Agregat kuantitas berbagai satuan barang.
                Panjang bar dibandingkan dengan gudang
                yang memiliki kuantitas tertinggi.
            </p>

        </x-ui.card>

        <x-ui.card
            id="admin-stock-condition"
            title="Kondisi stok"
            description="Record stok yang membutuhkan perhatian."
        >

            <div class="grid gap-4 sm:grid-cols-2">

                <div class="rounded-xl border
                            border-amber-200 bg-amber-50 p-4">

                    <p class="text-sm font-medium text-amber-800">
                        Stok rendah
                    </p>

                    <p
                        id="admin-low-stocks"
                        class="mt-2 text-3xl font-bold
                               tabular-nums text-amber-900"
                    >
                        {{ $attention['low_stocks'] }}
                    </p>

                    <p class="mt-2 text-xs text-amber-800">
                        Mendekati atau mencapai batas minimum.
                    </p>

                </div>

                <div class="rounded-xl border
                            border-red-200 bg-red-50 p-4">

                    <p class="text-sm font-medium text-red-800">
                        Stok habis
                    </p>

                    <p
                        id="admin-out-of-stocks"
                        class="mt-2 text-3xl font-bold
                               tabular-nums text-red-900"
                    >
                        {{ $attention['out_of_stocks'] }}
                    </p>

                    <p class="mt-2 text-xs text-red-800">
                        Tidak memiliki kuantitas tersedia.
                    </p>

                </div>

            </div>

            <dl class="mt-5 divide-y divide-app-border">

                <div class="flex justify-between gap-3 py-3">

                    <dt class="text-sm text-app-muted">
                        Gudang aktif
                    </dt>

                    <dd class="font-semibold text-app-text">
                        {{ $statistics['active_warehouses'] }}
                    </dd>

                </div>

                <div class="flex justify-between gap-3 py-3">

                    <dt class="text-sm text-app-muted">
                        Peminjaman aktif
                    </dt>

                    <dd class="font-semibold text-app-text">
                        {{ $statistics['active_loans'] }}
                    </dd>

                </div>

            </dl>

        </x-ui.card>

    </div>

    {{-- Approval queue --}}
    <x-ui.card
        id="admin-approval-queue"
        title="Antrian persetujuan"
        description="Pengajuan yang masih menunggu tindak lanjut."
    >

        <dl class="divide-y divide-app-border">

            @foreach ($approvalRows as $key => $label)

                <div class="flex items-center
                            justify-between gap-3 py-4
                            first:pt-0">

                    <dt class="text-sm text-app-muted">
                        {{ $label }}
                    </dt>

                    <dd
                        id="admin-queue-{{ $key }}"
                        class="shrink-0 rounded-full
                               px-3 py-1 text-xs font-semibold
                               tabular-nums
                               {{ $attention[$key] > 0
                                   ? 'bg-amber-50 text-amber-800'
                                   : 'bg-slate-100 text-slate-600' }}"
                    >
                        {{ $attention[$key] }}
                    </dd>

                </div>

            @endforeach

        </dl>

        <div class="mt-4 border-t border-app-border pt-4">

            <a
                href="{{ route('admin.account-approvals.index') }}"
                class="inline-flex items-center justify-center
                       gap-2 rounded-lg bg-brand-blue
                       px-4 py-2.5 text-sm font-semibold
                       text-white transition-colors
                       hover:bg-brand-blue-dark
                       focus-visible:outline-2
                       focus-visible:outline-offset-2
                       focus-visible:outline-brand-blue"
            >
                Buka persetujuan akun

                <svg
                    viewBox="0 0 24 24"
                    class="size-4"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M5 12h14m-7-7 7 7-7 7"/>
                </svg>

            </a>

            <p class="mt-3 text-xs leading-relaxed text-app-muted">
                Pengelolaan persetujuan peminjaman dan
                pengembalian akan tersedia pada modul transaksi.
            </p>

        </div>

    </x-ui.card>

    {{-- Stock alerts --}}
    <x-ui.card
        id="admin-stock-alerts"
        title="Barang membutuhkan perhatian"
        description="Maksimal 10 record, dengan prioritas stok habis."
    >

        @if ($stockAlerts->isNotEmpty())

            <div class="overflow-x-auto">

                <table class="w-full min-w-[640px]
                              text-left text-sm">

                    <thead class="border-b border-app-border
                                  bg-slate-50 text-xs
                                  text-app-muted">

                        <tr>
                            <th scope="col" class="px-4 py-3">
                                Barang
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Gudang
                            </th>

                            <th scope="col" class="px-4 py-3 text-right">
                                Tersedia
                            </th>

                            <th scope="col" class="px-4 py-3 text-right">
                                Minimum
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Kondisi
                            </th>
                        </tr>

                    </thead>

                    <tbody class="divide-y divide-app-border">

                        @foreach ($stockAlerts as $stock)

                            <tr class="hover:bg-slate-50">

                                <td class="px-4 py-4">

                                    <p class="font-medium text-app-text">
                                        {{ $stock->item->name }}
                                    </p>

                                    <p class="mt-1 text-xs text-app-muted">
                                        {{ $stock->item->code }}
                                    </p>

                                </td>

                                <td class="px-4 py-4 text-app-muted">
                                    {{ $stock->warehouse->name }}
                                </td>

                                <td class="px-4 py-4 text-right
                                           font-semibold text-app-text">
                                    {{ number_format(
                                        $stock->quantity_available,
                                        0, ',', '.'
                                    ) }}

                                    {{ $stock->item->unit }}
                                </td>

                                <td class="px-4 py-4 text-right text-app-muted">
                                    {{ number_format(
                                        $stock->minimum_stock,
                                        0, ',', '.'
                                    ) }}
                                </td>

                                <td class="px-4 py-4">

                                    @if ($stock->isOutOfStock())

                                        <span class="inline-flex whitespace-nowrap
                                                     rounded-full bg-red-100
                                                     px-3 py-1 text-xs font-medium
                                                     text-red-800">
                                            Stok habis
                                        </span>

                                    @else

                                        <span class="inline-flex whitespace-nowrap
                                                     rounded-full bg-amber-100
                                                     px-3 py-1 text-xs font-medium
                                                     text-amber-800">
                                            Stok rendah
                                        </span>

                                    @endif

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

            <p class="mt-4 text-xs text-app-muted">

                Menampilkan {{ $stockAlerts->count() }} dari
                {{ $attention['low_stocks'] + $attention['out_of_stocks'] }}
                record stok yang membutuhkan perhatian.

            </p>

        @else

            <x-ui.empty-state
                title="Tidak ada peringatan stok"
                description="Tidak ditemukan record stok operasional yang rendah atau habis."
            />

        @endif

    </x-ui.card>

</div>
