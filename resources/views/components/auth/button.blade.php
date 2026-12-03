@props([
    'type' => 'submit',
])

<button
    type="{{ $type }}"
    {{ $attributes->class([
        'inline-flex w-full items-center justify-center',
        'rounded-lg bg-brand-blue px-4 py-3.5',
        'text-sm font-semibold text-white shadow-sm',
        'transition hover:bg-brand-blue-dark',
        'focus-visible:outline-2',
        'focus-visible:outline-offset-2',
        'focus-visible:outline-brand-blue',
        'disabled:opacity-50',
    ]) }}
>
    {{ $slot }}
</button>
