
@props([
    'showText' => true,
])

<div {{ $attributes->class(['flex items-center gap-3']) }}>
    <div class="flex size-14 shrink-0 items-center
                justify-center rounded-xl bg-white p-2">

        <img
            src="{{ asset('images/branding/Logo-RemoveBG.png') }}"
            alt="Logo {{ config('app.name') }}"
            class="h-full w-full object-contain"
            width="56"
            height="56"
        >
    </div>

    @if ($showText)
        <div>
            <p class="text-lg font-bold tracking-tight">
                {{ config('app.name') }}
            </p>

            <p class="text-xs opacity-70">
                Management System
            </p>
        </div>
    @endif
</div>
