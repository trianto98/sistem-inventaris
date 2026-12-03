@props([
    'title' => 'Dashboard',
])

<header
    id="app-navbar"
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

    {{-- Right navbar --}}
    <div class="flex min-w-0 items-center
                gap-2 sm:gap-3">

        {{-- Notification Center will be added
             during Stage 6.8. --}}

        <x-layout.profile-dropdown />

    </div>

</header>
