@props([
    'quantity',
    'minimum' => 0,
])

@php
    $availableQuantity = (int) $quantity;

    $minimumStock = (int) $minimum;

    [$label, $tone] = match (true) {
        $availableQuantity < 0 || $minimumStock < 0
            => ['Stok tidak valid', 'danger'],

        $availableQuantity === 0
            => ['Stok habis', 'danger'],

        $availableQuantity <= $minimumStock
            => ['Stok rendah', 'warning'],

        default
            => ['Tersedia', 'success'],
    };
@endphp

<x-ui.badge
    :label="$label"
    :tone="$tone"
    {{ $attributes }}
/>
