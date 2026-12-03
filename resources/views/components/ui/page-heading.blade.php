@props([
    'title',
    'description' => null,
])

<div
    {{ $attributes->class([
        'flex flex-wrap items-start',
        'justify-between gap-4',
    ]) }}
>

    <div class="min-w-0 space-y-2">

        <h1 class="wrap-break-word text-2xl font-bold
                   tracking-tight text-app-text
                   sm:text-3xl">
            {{ $title }}
        </h1>

        @if ($description)

            <p class="text-sm leading-relaxed text-app-muted">
                {{ $description }}
            </p>

        @endif

    </div>

    @isset($actions)

        <div class="flex flex-wrap items-center gap-2">

            {{ $actions }}

        </div>

    @endisset

</div>
