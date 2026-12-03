@php
    $currentUser = auth()->user();

    $canManageAccounts = $currentUser->isAdmin()
        || $currentUser->isSuperadmin();
@endphp

<aside
    id="app-sidebar"
    aria-label="Sidebar aplikasi"
    tabindex="-1"
    class="flex w-full shrink-0 flex-col
           bg-sidebar text-sidebar-text
           lg:sticky lg:top-0 lg:h-dvh lg:w-sidebar"
>

    {{-- Branding --}}
    <div class="flex shrink-0 items-center
                justify-between gap-3
                border-b border-white/10
                px-5 py-5">

        <a
            href="{{ route('dashboard') }}"
            class="block min-w-0 rounded-lg
                   focus-visible:outline-2
                   focus-visible:outline-offset-4
                   focus-visible:outline-white"
        >
            <x-auth.brand class="text-white" />
        </a>

        {{-- Mobile close button --}}
        <button
            type="button"
            id="sidebar-close"
            data-sidebar-close
            aria-label="Tutup sidebar"
            class="hidden size-9 shrink-0
                   items-center justify-center
                   rounded-lg text-sidebar-text
                   transition-colors
                   hover:bg-sidebar-hover
                   hover:text-white
                   focus-visible:outline-2
                   focus-visible:outline-offset-2
                   focus-visible:outline-white"
        >
            <svg
                viewBox="0 0 24 24"
                class="size-5"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <path d="m6 6 12 12"/>
                <path d="M18 6 6 18"/>
            </svg>
        </button>

    </div>

    {{-- Navigation --}}
    <nav
        class="min-h-0 flex-1 space-y-6
               overflow-y-auto overscroll-contain
               px-4 py-5"
        aria-label="Navigasi utama"
    >

        {{-- Main menu --}}
        <div class="space-y-2">

            <p class="px-3 text-xs font-semibold
                      tracking-wider text-sidebar-muted">
                MENU UTAMA
            </p>

            <x-layout.sidebar-link
                :href="route('dashboard')"
                :active="request()->routeIs('dashboard')"
            >

            <x-layout.master-data-navigation />
            
                <svg
                    viewBox="0 0 24 24"
                    class="size-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect x="3" y="3" width="7" height="9" rx="1"/>
                    <rect x="14" y="3" width="7" height="5" rx="1"/>
                    <rect x="14" y="12" width="7" height="9" rx="1"/>
                    <rect x="3" y="16" width="7" height="5" rx="1"/>
                </svg>

                <span>Dashboard</span>
            </x-layout.sidebar-link>
        <x-layout.catalog-navigation />
        <x-layout.transaction-navigation />
        <x-layout.report-navigation />

            <x-layout.sidebar-link
                :href="route('notifications.index')"
                :active="request()->routeIs('notifications.*')"
            >
                <svg
                    viewBox="0 0 24 24"
                    class="size-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M10 21h4"/>
                </svg>

                <span>Notifikasi</span>
            </x-layout.sidebar-link>

            
            <x-layout.sidebar-link
                :href="route('profile.show')"
                :active="request()->routeIs('profile.*')"
            >
                <svg
                    viewBox="0 0 24 24"
                    class="size-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <circle cx="12" cy="7" r="4"/>
                    <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                </svg>

                <span>Profil saya</span>
            </x-layout.sidebar-link>

        </div>

        {{-- Administration menu --}}
        @if ($canManageAccounts)

            <div class="space-y-2">

                <p class="px-3 text-xs font-semibold
                          tracking-wider text-sidebar-muted">
                    ADMINISTRASI
                </p>

                <x-layout.sidebar-link
                    :href="route('admin.account-approvals.index')"
                    :active="request()->routeIs('admin.account-approvals.*')"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M2 21v-2a7 7 0 0 1 12-5"/>
                        <path d="m16 17 2 2 4-4"/>
                    </svg>

                    <span>Persetujuan Akun</span>
                </x-layout.sidebar-link>

            </div>

        @endif

    </nav>

    {{-- Sidebar bottom --}}
    <div class="shrink-0 border-t border-white/10 p-4">

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button
                type="submit"
                class="flex w-full items-center gap-3
                       rounded-lg px-3 py-2.5
                       text-sm font-medium
                       text-sidebar-text
                       transition-colors
                       hover:bg-sidebar-hover
                       hover:text-white
                       focus-visible:outline-2
                       focus-visible:outline-offset-2
                       focus-visible:outline-white"
            >
                <svg
                    viewBox="0 0 24 24"
                    class="size-5 shrink-0"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M10 4H5v16h5"/>
                    <path d="M10 12h11"/>
                    <path d="m17 8 4 4-4 4"/>
                </svg>

                <span>Keluar dari akun</span>
            </button>

        </form>

    </div>

</aside>
