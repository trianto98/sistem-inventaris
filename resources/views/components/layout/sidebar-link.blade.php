@props([
    'href',
    'active' => false,
])

<a
    href="{{ $href }}"

    @if ($active)
        aria-current="page"
    @endif

    {{ $attributes->class([
        'flex items-center gap-3 rounded-lg px-3 py-2.5',
        'text-sm font-medium transition-colors',
        'focus-visible:outline-2',
        'focus-visible:outline-offset-2',
        'focus-visible:outline-white',

        'bg-brand-blue text-white' => $active,

        'text-sidebar-text hover:bg-sidebar-hover hover:text-white'
            => ! $active,
    ]) }}
>
    {{ $slot }}
</a>
