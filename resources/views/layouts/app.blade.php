<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <meta name="color-scheme" content="light">

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/branding/Logo-RemoveBG.png') }}"
    >

    <title>
        @yield('title', 'Dashboard') | {{ config('app.name') }}
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
    ])

    @stack('styles')

</head>

<body class="min-h-dvh bg-app-background
             text-app-text antialiased">

    {{-- Keyboard accessibility --}}
    <a
        id="app-skip-link"
        href="#main-content"
        class="sr-only focus:not-sr-only
               focus:fixed focus:left-4 focus:top-4
               focus:z-50 focus:rounded-lg
               focus:bg-brand-blue focus:px-4
               focus:py-3 focus:text-white"
    >
        Langsung ke konten utama
    </a>

    {{-- Application shell --}}
    <div
        id="app-shell"
        class="flex min-h-dvh flex-col lg:flex-row"
    >

        {{-- Mobile sidebar backdrop --}}
        <div
            id="sidebar-backdrop"
            data-sidebar-backdrop
            aria-hidden="true"
            class="hidden"
        ></div>

        {{-- Sidebar --}}
        <x-layout.sidebar />

        {{-- Main application area --}}
        <div
            id="app-main"
            class="flex min-w-0 flex-1 flex-col"
        >

            {{-- Navbar --}}
            <x-layout.navbar
                :title="trim($__env->yieldContent('title', 'Dashboard'))"
            />

            {{-- Main content --}}
            <main
                id="main-content"
                tabindex="-1"
                class="flex-1 px-4 py-6
                       sm:px-6 lg:px-8 lg:py-8"
            >

                <div class="mx-auto w-full max-w-7xl">

                    {{-- Breadcrumb --}}
                    @hasSection('breadcrumb')

                        <nav
                            class="mb-5 text-sm text-app-muted"
                            aria-label="Breadcrumb"
                        >
                            @yield('breadcrumb')
                        </nav>

                    @endif

                    {{-- Flash messages --}}
                    <x-layout.flash-message />

                    {{-- Dynamic page content --}}
                    @yield('content')

                </div>

            </main>

            {{-- Footer --}}
            <x-layout.footer />

        </div>

    </div>

    @stack('scripts')

</body>
</html>
