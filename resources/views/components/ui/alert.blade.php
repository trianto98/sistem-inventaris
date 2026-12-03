@props([
    'tone' => 'info',
    'title' => null,
])

@php
    $toneClasses = match ($tone) {
        'success' => 'border-green-200 bg-green-50 text-green-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'danger' => 'border-red-200 bg-red-50 text-red-800',
        default => 'border-blue-200 bg-blue-50 text-blue-800',
    };
@endphp

<div
    role="{{ $tone === 'danger' ? 'alert' : 'status' }}"
    {{ $attributes->class([
        'flex items-start gap-3 rounded-lg border p-4',
        'text-sm leading-relaxed',
        $toneClasses,
    ]) }}
>
    <svg
        viewBox="0 0 24 24"
        class="mt-0.5 size-5 shrink-0"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        @switch($tone)

            @case('success')
                <circle cx="12" cy="12" r="9"/>
                <path d="m8 12 3 3 5-6"/>
                @break

            @case('warning')
                <path d="M12 3 2 20h20L12 3z"/>
                <path d="M12 9v4m0 3h.01"/>
                @break

            @case('danger')
                <circle cx="12" cy="12" r="9"/>
                <path d="m9 9 6 6m0-6-6 6"/>
                @break

            @default
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5m0-8h.01"/>

        @endswitch
    </svg>

    <div class="min-w-0 flex-1 wrap-break-word">

        @if ($title)
            <p class="mb-1 font-semibold">
                {{ $title }}
            </p>
        @endif

        <div>{{ $slot }}</div>

    </div>
</div>
