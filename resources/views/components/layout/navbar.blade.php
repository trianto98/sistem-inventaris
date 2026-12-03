@props([
    'title' => 'Dashboard',
])

@php
    $currentUser = auth()->user();

    $initial = mb_strtoupper(
        mb_substr($currentUser->name, 0, 1)
    );
@endphp

<header
    class="sticky top-0 z-20 flex min-h-navbar
           items-center justify-between gap-4
           border-b border-app-border
           bg-app-surface px-4 py-3
           sm:px-6 lg:px-8"
>
    {{-- Current page --}}
    <div class="min-w-0">

        <p class="truncate text-sm font-semibold text-app-text">
            {{ $title }}
        </p>

    </div>

    {{-- User information --}}
    <div class="flex min-w-0 items-center gap-3">

        <div class="hidden min-w-0 text-right sm:block">

            <p class="max-w-48 truncate text-sm
                      font-semibold text-app-text">
                {{ $currentUser->name }}
            </p>

            <p class="text-xs text-app-muted">
                {{ $currentUser->role?->display_name ?? '-' }}
            </p>

        </div>

        <div
            class="flex size-10 shrink-0 items-center
                   justify-center rounded-full
                   bg-blue-100 text-sm font-bold
                   text-brand-blue-dark"
            aria-hidden="true"
        >
            {{ $initial }}
        </div>

    </div>

</header>
