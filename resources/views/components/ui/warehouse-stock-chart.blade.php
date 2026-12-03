@props([
    'warehouses',
    'title' => 'Kuantitas tersedia per gudang',
    'description' => 'Stok dari barang, kategori, dan gudang aktif.',
])

@php
    $maximum = max(
        1,
        (int) $warehouses->max('available_quantity')
    );
@endphp

<x-ui.card
    :title="$title"
    :description="$description"
    {{ $attributes }}
>

    @forelse ($warehouses as $warehouse)

        @php
            $quantity = (int) $warehouse->available_quantity;

            $percentage = min(
                100,
                max(0, $quantity / $maximum * 100)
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
        Kuantitas merupakan agregat angka dari
        berbagai satuan barang. Panjang bar
        dibandingkan dengan gudang yang memiliki
        kuantitas tertinggi.
    </p>

</x-ui.card>
