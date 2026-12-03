@props([
    'title' => null,
    'description' => null,
])

<section
    {{ $attributes->class([
        'min-w-0 rounded-xl',
        'border border-app-border',
        'bg-app-surface shadow-sm',
    ]) }}
>

    @if ($title || $description)

        <div class="border-b border-app-border
                    px-5 py-4 sm:px-6">

            @if ($title)
                <h2 class="text-base font-semibold text-app-text">
                    {{ $title }}
                </h2>
            @endif

            @if ($description)
                <p class="mt-1 text-xs
                          leading-relaxed text-app-muted">
                    {{ $description }}
                </p>
            @endif

        </div>

    @endif

    <div class="p-5 sm:p-6">

        {{ $slot }}

    </div>

</section>
