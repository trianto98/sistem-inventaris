@props([
    'title' => 'Belum ada data',
    'description' => null,
])

<div
    {{ $attributes->class([
        'flex flex-col items-center',
        'justify-center px-4 py-10',
        'text-center',
    ]) }}
>

    <div class="mb-4 flex size-14
                items-center justify-center
                rounded-full bg-slate-100
                text-slate-400"
         aria-hidden="true">

        <svg
            viewBox="0 0 24 24"
            class="size-7"
            fill="none"
            stroke="currentColor"
            stroke-width="1.5"
            stroke-linecap="round"
            stroke-linejoin="round"
        >
            <path d="M4 4h16l2 10v5a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1v-5z"/>
            <path d="M2 14h6l2 3h4l2-3h6"/>
        </svg>

    </div>

    <p class="text-sm font-semibold text-app-text">
        {{ $title }}
    </p>

    @if ($description)

        <p class="mt-2 max-w-sm text-xs
                  leading-relaxed text-app-muted">
            {{ $description }}
        </p>

    @endif

    {{ $slot }}

</div>
