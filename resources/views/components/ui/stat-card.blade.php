@props([
    'label',
    'value' => 0,
    'description' => null,
    'tone' => 'blue',
])

@php
    $iconClasses = match ($tone) {
        'green' => 'bg-green-50 text-green-700',
        'amber' => 'bg-amber-50 text-amber-700',
        'red' => 'bg-red-50 text-red-700',
        'purple' => 'bg-purple-50 text-purple-700',
        'teal' => 'bg-teal-50 text-teal-700',
        'slate' => 'bg-slate-100 text-slate-700',
        default => 'bg-blue-50 text-brand-blue',
    };
@endphp

<div
    {{ $attributes->class([
        'min-w-0 rounded-xl',
        'border border-app-border',
        'bg-app-surface p-5 shadow-sm',
    ]) }}
>

    <div class="flex items-start justify-between gap-3">

        <div class="min-w-0 flex-1">

            <p class="text-sm font-medium
                      leading-relaxed text-app-muted">
                {{ $label }}
            </p>

            <p class="mt-2 break-all text-3xl
                      font-bold tracking-tight
                      text-app-text tabular-nums">
                {{ number_format($value, 0, ',', '.') }}
            </p>

        </div>

        @isset($icon)

            <div
                class="flex size-11 shrink-0 items-center
                       justify-center rounded-xl
                       {{ $iconClasses }}"
                aria-hidden="true"
            >
                {{ $icon }}
            </div>

        @endisset

    </div>

    @if ($description)

        <p class="mt-3 text-xs leading-relaxed text-app-muted">
            {{ $description }}
        </p>

    @endif

</div>
