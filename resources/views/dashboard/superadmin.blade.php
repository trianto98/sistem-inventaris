@php
    $statistics = $dashboard['statistics'];
    $warehouseStocks = $dashboard['warehouseStocks'];
    $userStatuses = $dashboard['userStatuses'];
    $attention = $dashboard['attention'];
    $recentActivities = $dashboard['recentActivities'];

    $maxWarehouseQuantity = max(
        1,
        (int) $warehouseStocks->max('available_quantity')
    );

    $totalUsers = array_sum($userStatuses);

    $statusDefinitions = [
        'active' => [
            'label' => 'Aktif',
            'color' => '#15803d',
        ],
        'pending' => [
            'label' => 'Menunggu persetujuan',
            'color' => '#d97706',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'color' => '#b91c1c',
        ],
        'inactive' => [
            'label' => 'Nonaktif',
            'color' => '#94a3b8',
        ],
        'other' => [
            'label' => 'Lainnya',
            'color' => '#475569',
        ],
    ];

    $statCards = [
        [
            'key' => 'active_items',
            'label' => 'Jenis barang aktif',
            'description' => 'Barang dan kategori aktif',
            'tone' => 'blue',
            'icon' => 'package',
        ],
        [
            'key' => 'available_quantity',
            'label' => 'Kuantitas tersedia',
            'description' => 'Agregat stok operasional',
            'tone' => 'teal',
            'icon' => 'layers',
        ],
        [
            'key' => 'active_warehouses',
            'label' => 'Gudang aktif',
            'description' => 'Lokasi penyimpanan aktif',
            'tone' => 'purple',
            'icon' => 'warehouse',
        ],
        [
            'key' => 'active_loans',
            'label' => 'Peminjaman aktif',
            'description' => 'Belum dikembalikan seluruhnya',
            'tone' => 'blue',
            'icon' => 'loan',
        ],
        [
            'key' => 'pending_accounts',
            'label' => 'Registrasi pending',
            'description' => 'Menunggu persetujuan',
            'tone' => 'amber',
            'icon' => 'users',
        ],
        [
            'key' => 'active_users',
            'label' => 'Pengguna aktif',
            'description' => 'Seluruh role pengguna',
            'tone' => 'green',
            'icon' => 'users',
        ],
    ];

    $attentionRows = [
        'pending_accounts' => 'Registrasi pending',
        'pending_loans' => 'Peminjaman pending',
        'pending_returns' => 'Pengembalian pending',
        'low_stocks' => 'Stok rendah, belum habis',
        'out_of_stocks' => 'Stok habis',
        'overdue_loans' => 'Peminjaman terlambat',
    ];

    $activityLabels = [
        'superadmin_created' => 'Superadmin dibuat',
        'registered' => 'Registrasi pengguna baru',
        'login_success' => 'Pengguna berhasil login',
        'login_failed' => 'Percobaan login gagal',
        'logout' => 'Pengguna keluar dari sistem',
        'account_approved' => 'Registrasi disetujui',
        'account_rejected' => 'Registrasi ditolak',
    ];
@endphp

<div id="superadmin-dashboard" class="mt-8 space-y-8">

    {{-- Statistics --}}
    <section aria-labelledby="statistics-heading">

        <div class="mb-4">

            <h2
                id="statistics-heading"
                class="text-xl font-semibold text-app-text"
            >
                Ringkasan Inventaris
            </h2>

            <p class="mt-1 text-sm text-app-muted">
                Statistik terkini berdasarkan data sistem.
            </p>

        </div>

        <div class="grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-3">

            @foreach ($statCards as $stat)

                <x-ui.stat-card
                    :label="$stat['label']"
                    :value="$statistics[$stat['key']]"
                    :description="$stat['description']"
                    :tone="$stat['tone']"
                    :id="'stat-' . $stat['key']"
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
                        >

                            @switch($stat['icon'])

                                @case('package')
                                    <path d="m12 3 9 5v9l-9 5-9-5V8z"/>
                                    <path d="m3 8 9 5 9-5M12 13v9"/>
                                    @break

                                @case('layers')
                                    <path d="m12 3 10 5-10 5L2 8z"/>
                                    <path d="m2 12 10 5 10-5"/>
                                    <path d="m2 16 10 5 10-5"/>
                                    @break

                                @case('warehouse')
                                    <path d="M3 21V8l9-5 9 5v13"/>
                                    <path d="M7 21V12h10v9"/>
                                    <path d="M7 16h10"/>
                                    @break

                                @case('loan')
                                    <path d="M3 7h18m-4-4 4 4-4 4"/>
                                    <path d="M21 17H3m4-4-4 4 4 4"/>
                                    @break

                                @default
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
                                    <path d="M17 4a4 4 0 0 1 0 7"/>
                                    <path d="M22 21v-2a7 7 0 0 0-4-6"/>
                            @endswitch

                        </svg>

                    </x-slot:icon>

                </x-ui.stat-card>

            @endforeach

        </div>

    </section>

    {{-- Warehouse and account statistics --}}
    <div class="grid min-w-0 gap-6 xl:grid-cols-2">

        {{-- Warehouse stocks --}}
        <x-ui.card
            id="warehouse-stock-chart"
            title="Kuantitas tersedia per gudang"
            description="Stok dari barang, kategori, dan gudang aktif."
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
                                     text-app-text tabular-nums">
                            {{ number_format($quantity, 0, ',', '.') }}
                        </span>

                    </div>

                    <div class="h-2.5 overflow-hidden
                                rounded-full bg-slate-100"
                         aria-hidden="true">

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
                Kuantitas merupakan agregat angka dari
                berbagai satuan barang. Panjang bar
                dibandingkan dengan gudang yang memiliki
                kuantitas tertinggi.
            </p>

        </x-ui.card>

        {{-- User status --}}
        <x-ui.card
            id="user-status-chart"
            title="Status akun pengguna"
            description="Distribusi status seluruh akun."
        >

            <div class="flex flex-col items-center gap-6
                        sm:flex-row sm:justify-between">

                {{-- SVG donut chart --}}
                <svg
                    viewBox="0 0 120 120"
                    class="size-36 shrink-0"
                    aria-hidden="true"
                >
                    <circle
                        cx="60"
                        cy="60"
                        r="45"
                        fill="none"
                        stroke="#e2e8f0"
                        stroke-width="16"
                    />

                    @php
                        $circumference = 2 * pi() * 45;
                        $offset = 0;
                    @endphp

                    @foreach ($statusDefinitions as $key => $status)

                        @php
                            $count = $userStatuses[$key];

                            $length = $totalUsers > 0
                                ? $count / $totalUsers * $circumference
                                : 0;
                        @endphp

                        @if ($count > 0)

                            <circle
                                cx="60"
                                cy="60"
                                r="45"
                                fill="none"
                                stroke="{{ $status['color'] }}"
                                stroke-width="16"
                                stroke-dasharray="{{ $length }} {{ $circumference - $length }}"
                                stroke-dashoffset="{{ -$offset }}"
                                transform="rotate(-90 60 60)"
                            />

                        @endif

                        @php
                            $offset += $length;
                        @endphp

                    @endforeach

                    <text
                        x="60"
                        y="59"
                        text-anchor="middle"
                        class="fill-app-text text-xl font-bold"
                    >
                        {{ $totalUsers }}
                    </text>

                    <text
                        x="60"
                        y="75"
                        text-anchor="middle"
                        class="fill-app-muted text-[9px]"
                    >
                        Akun
                    </text>

                </svg>

                {{-- Accessible chart legend --}}
                <dl class="w-full min-w-0 flex-1 space-y-3">

                    @foreach ($statusDefinitions as $key => $status)

                        <div class="flex items-center
                                    justify-between gap-3">

                            <dt class="flex min-w-0 items-center
                                       gap-2 text-xs text-app-muted">

                                <span
                                    class="size-2.5 shrink-0 rounded-full"
                                    style="background-color: {{ $status['color'] }}"
                                    aria-hidden="true"
                                ></span>

                                <span>{{ $status['label'] }}</span>

                            </dt>

                            <dd class="shrink-0 text-sm font-semibold
                                       text-app-text tabular-nums">
                                {{ $userStatuses[$key] }}
                            </dd>

                        </div>

                    @endforeach

                    <div class="flex justify-between gap-3
                                border-t border-app-border pt-3">

                        <dt class="text-sm font-medium text-app-text">
                            Total akun
                        </dt>

                        <dd class="font-bold text-app-text">
                            {{ $totalUsers }}
                        </dd>

                    </div>

                </dl>

            </div>

        </x-ui.card>

    </div>

    {{-- Attention and recent activity --}}
    <div class="grid min-w-0 gap-6 xl:grid-cols-2">

        <x-ui.card
            id="attention-panel"
            title="Perhatian diperlukan"
            description="Kondisi yang membutuhkan tindak lanjut."
        >

            <dl class="divide-y divide-app-border">

                @foreach ($attentionRows as $key => $label)

                    <div class="flex items-center
                                justify-between gap-3
                                py-3 first:pt-0 last:pb-0">

                        <dt class="min-w-0 text-sm text-app-muted">

                            @if ($key === 'pending_accounts')

                                <a
                                    href="{{ route('admin.account-approvals.index') }}"
                                    class="font-medium
                                           text-brand-blue
                                           hover:underline"
                                >
                                    {{ $label }}
                                </a>

                            @else

                                {{ $label }}

                            @endif

                        </dt>

                        <dd
                            id="attention-{{ $key }}"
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

        </x-ui.card>

        {{-- Recent activities --}}
        <x-ui.card
            id="recent-activities"
            title="Aktivitas terbaru"
            description="Delapan aktivitas terakhir dalam sistem."
        >

            @forelse ($recentActivities as $activity)

                <div class="flex items-start gap-3
                            border-b border-app-border
                            py-3 first:pt-0
                            last:border-0 last:pb-0">

                    <div class="flex size-9 shrink-0
                                items-center justify-center
                                rounded-lg bg-blue-50
                                text-brand-blue">

                        <svg
                            viewBox="0 0 24 24"
                            class="size-5"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 7v5l3 2"/>
                        </svg>

                    </div>

                    <div class="min-w-0 flex-1">

                        <p class="wrap-break-word text-sm
                                  font-medium text-app-text">
                            {{ $activityLabels[$activity->action]
                                ?? 'Aktivitas sistem' }}
                        </p>

                        <p class="mt-1 wrap-break-word
                                  text-xs text-app-muted">
                            {{ $activity->actor?->name
                                ?? 'Sistem / Guest' }}
                        </p>

                        <time
                            datetime="{{ $activity->occurred_at->toIso8601String() }}"
                            class="mt-1 block text-xs text-app-muted"
                        >
                            {{ $activity->occurred_at
                                ->translatedFormat('d M Y, H:i') }}
                        </time>

                    </div>

                </div>

            @empty

                <x-ui.empty-state
                    title="Belum ada aktivitas"
                    description="Aktivitas sistem akan ditampilkan setelah tersedia."
                />

            @endforelse

        </x-ui.card>

    </div>

</div>
