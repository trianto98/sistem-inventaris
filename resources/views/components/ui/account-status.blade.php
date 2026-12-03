@props(['status'])

@php
    [$label, $tone] = match ($status) {
        'active' => ['Aktif', 'success'],
        'pending' => ['Menunggu persetujuan', 'warning'],
        'rejected' => ['Ditolak', 'danger'],
        'inactive' => ['Nonaktif', 'neutral'],
        default => ['Tidak diketahui', 'neutral'],
    };
@endphp

<x-ui.badge
    :label="$label"
    :tone="$tone"
    {{ $attributes }}
/>
