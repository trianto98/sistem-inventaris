@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
])

@php
    $variantClasses = match ($variant) {
        'secondary' => 'border border-app-border bg-white text-app-text hover:bg-slate-50',
        'success' => 'bg-green-700 text-white hover:bg-green-800',
        'danger' => 'bg-red-700 text-white hover:bg-red-800',
        'ghost' => 'text-slate-600 hover:bg-slate-100',
        default => 'bg-brand-blue text-white hover:bg-brand-blue-dark',
    };

    $sizeClasses = match ($size) {
        'sm' => 'px-3 py-2 text-xs',
        'lg' => 'px-5 py-3 text-base',
        default => 'px-4 py-2.5 text-sm',
    };

    $classes = [
        'inline-flex items-center justify-center gap-2',
        'rounded-lg font-semibold transition-colors',
        'focus-visible:outline-2 focus-visible:outline-offset-2',
        'focus-visible:outline-brand-blue',
        'disabled:cursor-not-allowed disabled:opacity-50',
        $variantClasses,
        $sizeClasses,
    ];
@endphp

@if ($href !== null && ! $disabled)

    <a
        href="{{ $href }}"
        {{ $attributes->class($classes) }}
    >
        {{ $slot }}
    </a>

@elseif ($href !== null && $disabled)

    <span
        role="link"
        aria-disabled="true"
        {{ $attributes->class([
            ...$classes,
            'cursor-not-allowed opacity-50',
        ]) }}
    >
        {{ $slot }}
    </span>

@else

    <button
        type="{{ $type }}"
        @disabled($disabled)
        {{ $attributes->class($classes) }}
    >
        {{ $slot }}
    </button>

@endif
