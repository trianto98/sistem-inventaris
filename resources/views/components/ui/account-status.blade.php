@props([
    'status',
])

@php
    $configuration = match ($status) {
        'active' => [
            'label' => 'Aktif',
            'class' => 'bg-green-100 text-green-800',
        ],
        'pending' => [
            'label' => 'Menunggu persetujuan',
            'class' => 'bg-amber-100 text-amber-800',
        ],
        'rejected' => [
            'label' => 'Ditolak',
            'class' => 'bg-red-100 text-red-800',
        ],
        'inactive' => [
            'label' => 'Nonaktif',
            'class' => 'bg-slate-200 text-slate-700',
        ],
        default => [
            'label' => 'Tidak diketahui',
            'class' => 'bg-slate-100 text-slate-600',
        ],
    };
@endphp

<span {{ $attributes->class([
    'inline-flex items-center gap-1.5 rounded-full',
    'px-3 py-1 text-xs font-semibold',
    $configuration['class'],
]) }}>
    <span
        class="size-1.5 rounded-full bg-current"
        aria-hidden="true"
    ></span>

    {{ $configuration['label'] }}
</span>
