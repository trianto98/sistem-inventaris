@props([
    'tone' => 'neutral',
    'label' => null,
])

@php
    $toneClasses = match ($tone) {
        'success' => 'bg-green-100 text-green-800',
        'warning' => 'bg-amber-100 text-amber-800',
        'danger' => 'bg-red-100 text-red-800',
        'info' => 'bg-blue-100 text-blue-800',
        'teal' => 'bg-teal-100 text-teal-800',
        'purple' => 'bg-purple-100 text-purple-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span
    {{ $attributes->class([
        'inline-flex items-center rounded-full',
        'px-3 py-1 text-xs font-medium',
        $toneClasses,
    ]) }}
>
    @if ($label !== null)
        {{ $label }}
    @else
        {{ $slot }}
    @endif
</span>
