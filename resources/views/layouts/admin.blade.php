<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="{{ csrf_token() }}">

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/branding/Logo-RemoveBG.png') }}"
    >

    <title>
        @yield('title', 'Administrasi') | {{ config('app.name') }}
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js',
    ])
</head>

<body class="min-h-screen bg-slate-100">

    <header class="bg-brand-navy text-white shadow-sm">

        <div class="mx-auto flex max-w-7xl flex-wrap
                    items-center justify-between gap-4
                    px-4 py-4 sm:px-6 lg:px-8">

            <a href="{{ route('dashboard') }}">
                <x-auth.brand />
            </a>

            <div class="flex items-center gap-4">

                <div class="hidden text-right sm:block">
                    <p class="text-sm font-semibold">
                        {{ auth()->user()->name }}
                    </p>

                    <p class="text-xs text-blue-200">
                        {{ auth()->user()->role?->display_name }}
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('logout') }}"
                >
                    @csrf

                    <button
                        type="submit"
                        class="rounded-lg border border-white/30
                               px-4 py-2 text-sm font-medium
                               transition hover:bg-white/10"
                    >
                        Keluar
                    </button>
                </form>

            </div>
        </div>

    </header>

    <main class="mx-auto max-w-7xl px-4 py-8
                 sm:px-6 lg:px-8">

        <nav class="mb-6 text-sm text-slate-500"
             aria-label="Breadcrumb">

            <a
                href="{{ route('dashboard') }}"
                class="hover:text-brand-blue"
            >
                Dashboard
            </a>

            <span class="mx-2">/</span>

            @yield('breadcrumb', 'Administrasi')

        </nav>

        @if (session('success'))
            <div
                role="status"
                class="mb-6 rounded-lg border border-green-200
                       bg-green-50 p-4 text-sm text-green-800"
            >
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div
                role="alert"
                class="mb-6 rounded-lg border border-red-200
                       bg-red-50 p-4 text-sm text-red-800"
            >
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div
                role="alert"
                class="mb-6 rounded-lg border border-red-200
                       bg-red-50 p-4 text-sm text-red-800"
            >
                <p class="mb-2 font-semibold">
                    Terdapat kesalahan pada pengajuan.
                </p>

                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

    </main>

    <footer class="px-4 py-6 text-center text-xs
                   text-slate-400">

        &copy; {{ now()->year }} {{ config('app.name') }}

    </footer>

</body>
</html>
