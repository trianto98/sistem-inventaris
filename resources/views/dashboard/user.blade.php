@php
    $statistics = $dashboard['statistics'];
    $attention = $dashboard['attention'];
    $activeLoans = $dashboard['activeLoans'];
    $availableItems = $dashboard['availableItems'];
    $recentLoans = $dashboard['recentLoans'];

    $statCards = [
        [
            'key' => 'available_items',
            'label' => 'Jenis barang tersedia',
            'description' => 'Barang dengan stok operasional',
            'tone' => 'blue',
        ],
        [
            'key' => 'active_loans',
            'label' => 'Peminjaman aktif saya',
            'description' => 'Belum dikembalikan seluruhnya',
            'tone' => 'teal',
        ],
        [
            'key' => 'pending_loans',
            'label' => 'Menunggu persetujuan',
            'description' => 'Pengajuan peminjaman saya',
            'tone' => 'amber',
        ],
        [
            'key' => 'completed_loans',
            'label' => 'Peminjaman selesai',
            'description' => 'Sudah dikembalikan seluruhnya',
            'tone' => 'green',
        ],
    ];

    $attentionRows = [
        [
            'key' => 'overdue_loans',
            'label' => 'Peminjaman terlambat',
            'class' => 'bg-red-100 text-red-800',
        ],
        [
            'key' => 'due_soon_loans',
            'label' => 'Jatuh tempo dalam 3 hari',
            'class' => 'bg-amber-100 text-amber-800',
        ],
        [
            'key' => 'pending_returns',
            'label' => 'Pengembalian menunggu persetujuan',
            'class' => 'bg-blue-100 text-blue-800',
        ],
    ];

    $loanStatusClasses = [
        'pending' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-green-100 text-green-800',
        'partially_returned' => 'bg-blue-100 text-blue-800',
        'returned' => 'bg-teal-100 text-teal-800',
        'rejected' => 'bg-red-100 text-red-800',
        'cancelled' => 'bg-slate-100 text-slate-700',
    ];
@endphp

<div id="user-dashboard" class="mt-8 space-y-8">

    {{-- Personal statistics --}}
    <section aria-labelledby="user-statistics-heading">

        <div class="mb-4">

            <h2
                id="user-statistics-heading"
                class="text-xl font-semibold text-app-text"
            >
                Ringkasan Peminjaman Saya
            </h2>

            <p class="mt-1 text-sm text-app-muted">
                Pantau ketersediaan barang dan transaksi kamu.
            </p>

        </div>

        <div class="grid grid-cols-1 gap-4
                    sm:grid-cols-2 xl:grid-cols-4">

            @foreach ($statCards as $stat)

                <x-ui.stat-card
                    :id="'user-stat-' . $stat['key']"
                    :label="$stat['label']"
                    :value="$statistics[$stat['key']]"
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

                                @case('available_items')
                                    <path d="m12 3 9 5v9l-9 5-9-5V8z"/>
                                    <path d="m3 8 9 5 9-5M12 13v9"/>
                                    @break

                                @case('active_loans')
                                    <path d="M3 7h18m-4-4 4 4-4 4"/>
                                    <path d="M21 17H3m4-4-4 4 4 4"/>
                                    @break

                                @case('pending_loans')
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 7v5l3 2"/>
                                    @break

                                @default
                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="m8 12 3 3 5-6"/>

                            @endswitch

                        </svg>

                    </x-slot:icon>

                </x-ui.stat-card>

            @endforeach

        </div>

    </section>

    {{-- Personal attention --}}
    <x-ui.card
        id="user-attention-panel"
        title="Perhatian diperlukan"
        description="Informasi transaksi kamu yang membutuhkan tindak lanjut."
    >

        <dl class="divide-y divide-app-border">

            @foreach ($attentionRows as $row)

                <div class="flex items-center
                            justify-between gap-4
                            py-3 first:pt-0 last:pb-0">

                    <dt class="min-w-0 text-sm text-app-muted">
                        {{ $row['label'] }}
                    </dt>

                    <dd
                        id="user-attention-{{ $row['key'] }}"
                        class="shrink-0 rounded-full
                               px-3 py-1 text-xs font-semibold
                               tabular-nums
                               {{ $attention[$row['key']] > 0
                                   ? $row['class']
                                   : 'bg-slate-100 text-slate-600' }}"
                    >
                        {{ $attention[$row['key']] }}
                    </dd>

                </div>

            @endforeach

        </dl>

    </x-ui.card>

    {{-- Active loans --}}
    <x-ui.card
        id="user-active-loans"
        title="Peminjaman aktif saya"
        description="Maksimal lima peminjaman aktif berdasarkan jatuh tempo terdekat."
    >

        @forelse ($activeLoans as $loan)

            <article class="border-b border-app-border
                            py-4 first:pt-0 last:border-0
                            last:pb-0">

                <div class="flex flex-wrap items-start
                            justify-between gap-3">

                    <div class="min-w-0">

                        <p class="wrap-break-word text-sm
                                  font-semibold text-app-text">
                            {{ $loan->loan_number }}
                        </p>

                        <p class="mt-1 wrap-break-word
                                  text-xs text-app-muted">
                            {{ $loan->purpose }}
                        </p>

                    </div>

                    <span class="inline-flex rounded-full
                                 px-3 py-1 text-xs font-medium
                                 {{ $loanStatusClasses[$loan->status->value]
                                     ?? 'bg-slate-100 text-slate-700' }}">
                        {{ $loan->status->label() }}
                    </span>

                </div>

                <dl class="mt-4 grid gap-3 sm:grid-cols-2">

                    <div>

                        <dt class="text-xs text-app-muted">
                            Tanggal peminjaman
                        </dt>

                        <dd class="mt-1 text-sm font-medium text-app-text">
                            {{ $loan->loan_date->translatedFormat('d F Y') }}
                        </dd>

                    </div>

                    <div>

                        <dt class="text-xs text-app-muted">
                            Jatuh tempo
                        </dt>

                        <dd class="mt-1 text-sm font-medium
                                   {{ $loan->isOverdue()
                                       ? 'text-red-700'
                                       : 'text-app-text' }}">

                            {{ $loan->due_date->translatedFormat('d F Y') }}

                            @if ($loan->isOverdue())
                                <span class="ml-1 text-xs">
                                    (Terlambat)
                                </span>
                            @endif

                        </dd>

                    </div>

                </dl>

            </article>

        @empty

            <x-ui.empty-state
                title="Belum ada peminjaman aktif"
                description="Peminjaman yang disetujui akan ditampilkan di sini."
            />

        @endforelse

    </x-ui.card>

    {{-- Available inventory --}}
    <x-ui.card
        id="user-available-items"
        title="Barang tersedia"
        description="Maksimal enam jenis barang dengan stok operasional positif."
    >

        @forelse ($availableItems as $item)

            <article class="flex flex-wrap items-center
                            justify-between gap-3
                            border-b border-app-border
                            py-4 first:pt-0 last:border-0
                            last:pb-0">

                <div class="flex min-w-0 flex-1
                            items-center gap-3">

                    <div
                        class="flex size-11 shrink-0
                               items-center justify-center
                               rounded-lg bg-slate-100
                               text-slate-600"
                        aria-hidden="true"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            class="size-6"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="m12 3 9 5v9l-9 5-9-5V8z"/>
                            <path d="m3 8 9 5 9-5M12 13v9"/>
                        </svg>

                    </div>

                    <div class="min-w-0">

                        <p class="wrap-break-word text-sm
                                  font-semibold text-app-text">
                            {{ $item->name }}
                        </p>

                        <p class="mt-1 wrap-break-word
                                  text-xs text-app-muted">
                            {{ $item->code }}
                            &middot;
                            {{ $item->category?->name ?? '-' }}
                        </p>

                    </div>

                </div>

                <div class="shrink-0 text-right">

                    <p class="text-sm font-semibold
                              tabular-nums text-green-700">

                        {{ number_format(
                            (int) $item->available_quantity,
                            0, ',', '.'
                        ) }}

                        {{ $item->unit }}

                    </p>

                    <p class="mt-1 text-xs text-app-muted">
                        Tersedia
                    </p>

                </div>

            </article>

        @empty

            <x-ui.empty-state
                title="Belum ada barang tersedia"
                description="Barang dengan stok operasional positif akan tampil di sini."
            />

        @endforelse

        <p class="mt-4 border-t border-app-border
                  pt-4 text-xs leading-relaxed text-app-muted">
            Ketersediaan barang dapat berubah sesuai transaksi.
            Katalog lengkap dan pengajuan peminjaman akan
            tersedia pada modul berikutnya.
        </p>

    </x-ui.card>

    {{-- Recent personal loans --}}
    <x-ui.card
        id="user-recent-loans"
        title="Riwayat peminjaman saya"
        description="Lima pengajuan peminjaman terbaru milik kamu."
    >

        @if ($recentLoans->isNotEmpty())

            <div class="overflow-x-auto">

                <table class="w-full min-w-[600px]
                              text-left text-sm">

                    <thead class="border-b border-app-border
                                  bg-slate-50 text-xs
                                  text-app-muted">

                        <tr>

                            <th scope="col" class="px-4 py-3">
                                Nomor peminjaman
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Tanggal
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Jatuh tempo
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Status
                            </th>

                        </tr>

                    </thead>

                    <tbody class="divide-y divide-app-border">

                        @foreach ($recentLoans as $loan)

                            <tr class="hover:bg-slate-50">

                                <td class="px-4 py-4 font-medium text-app-text">
                                    {{ $loan->loan_number }}
                                </td>

                                <td class="px-4 py-4 text-app-muted">
                                    {{ $loan->loan_date->translatedFormat('d M Y') }}
                                </td>

                                <td class="px-4 py-4 text-app-muted">
                                    {{ $loan->due_date->translatedFormat('d M Y') }}
                                </td>

                                <td class="px-4 py-4">

                                    <span class="inline-flex whitespace-nowrap
                                                 rounded-full px-3 py-1
                                                 text-xs font-medium
                                                 {{ $loanStatusClasses[$loan->status->value]
                                                     ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $loan->status->label() }}
                                    </span>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <x-ui.empty-state
                title="Belum ada riwayat peminjaman"
                description="Riwayat pengajuan kamu akan ditampilkan setelah tersedia."
            />

        @endif

    </x-ui.card>

</div>
