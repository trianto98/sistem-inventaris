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

    {{-- Left navbar --}}
    <div class="flex min-w-0 items-center gap-3">

        {{-- Mobile sidebar toggle --}}
        <button
            type="button"
            id="sidebar-toggle"
            data-sidebar-toggle
            aria-label="Buka sidebar"
            aria-controls="app-sidebar"
            aria-expanded="false"
            class="hidden size-10 shrink-0
                   items-center justify-center
                   rounded-lg text-slate-600
                   transition-colors
                   hover:bg-slate-100
                   hover:text-app-text
                   focus-visible:outline-2
                   focus-visible:outline-offset-2
                   focus-visible:outline-brand-blue"
        >
            <svg
                viewBox="0 0 24 24"
                class="size-6"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M4 6h16"/>
                <path d="M4 12h16"/>
                <path d="M4 18h16"/>
            </svg>
        </button>

        {{-- Current page --}}
        <p class="truncate text-sm
                  font-semibold text-app-text">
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
