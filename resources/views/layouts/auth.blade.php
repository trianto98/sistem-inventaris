<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/branding/Logo-RemoveBG.png') }}"
    >
    <title>
        @yield('title', 'Authentication') | {{ config('app.name') }}
    </title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body class="min-h-screen">

    <main class="grid min-h-screen lg:grid-cols-2">

        {{-- Left branding panel --}}
        <aside
            class="relative hidden overflow-hidden
                   bg-brand-navy p-10 text-white lg:flex
                   lg:flex-col lg:justify-between xl:p-16"
        >
            <div
                class="pointer-events-none absolute
                       -right-32 -top-32 size-96 rounded-full
                       bg-blue-400/10"
                aria-hidden="true"
            ></div>

            <div
                class="pointer-events-none absolute
                       -bottom-32 -left-32 size-96
                       rounded-full bg-blue-500/10"
                aria-hidden="true"
            ></div>

            <div class="relative">
                <x-auth.brand />
            </div>

            <div class="relative mx-auto w-full max-w-lg space-y-8">

                {{-- Inventory illustration --}}
                <div class="mx-auto max-w-sm">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 320 240"
                        class="w-full"
                        fill="none"
                        aria-hidden="true"
                    >
                        <circle
                            cx="160" cy="120" r="110"
                            fill="#ffffff" opacity=".04"
                        />

                        <circle
                            cx="160" cy="120" r="90"
                            stroke="#93c5fd"
                            stroke-dasharray="5 6"
                            opacity=".25"
                        />

                        <g
                            stroke="#93c5fd"
                            stroke-width="1.8"
                            stroke-linejoin="round"
                        >
                            @foreach ([
                                [65, 35],
                                [145, 35],
                                [65, 110],
                                [145, 110],
                            ] as [$x, $y])
                                <g transform="translate({{ $x }} {{ $y }})">
                                    <path
                                        d="M0 20 35 2 70 20 35 38Z"
                                        fill="#345e94"
                                    />

                                    <path
                                        d="M0 20v44l35 18V38Z"
                                        fill="#193a65"
                                    />

                                    <path
                                        d="M70 20v44L35 82V38Z"
                                        fill="#224a7e"
                                    />

                                    <path
                                        d="m17 11 35 18v15"
                                    />
                                </g>
                            @endforeach
                        </g>

                        <rect
                            x="215" y="145"
                            width="70" height="65"
                            rx="14"
                            fill="#2563eb"
                        />

                        <path
                            d="m232 177 12 12 25-28"
                            stroke="white"
                            stroke-width="5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />

                        <circle
                            cx="40" cy="65" r="4"
                            fill="#93c5fd"
                        />

                        <circle
                            cx="270" cy="55" r="5"
                            fill="#93c5fd"
                            opacity=".7"
                        />
                    </svg>
                </div>

                <div class="space-y-4">
                    <h2
                        class="text-3xl font-bold leading-tight
                               tracking-tight xl:text-4xl"
                    >
                        Kelola inventaris dengan lebih mudah.
                    </h2>

                    <p class="leading-relaxed text-blue-100/80">
                        Satu sistem terintegrasi untuk pengelolaan
                        barang, stok, peminjaman, dan pengembalian.
                    </p>
                </div>

                <div class="space-y-3 border-t border-white/10 pt-6">
                    @foreach ([
                        'Pengelolaan stok terpusat',
                        'Peminjaman dan pengembalian barang',
                        'Riwayat aktivitas yang tercatat',
                    ] as $feature)
                        <div class="flex items-center gap-3">
                            <svg
                                viewBox="0 0 24 24"
                                class="size-5 shrink-0 text-blue-300"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                aria-hidden="true"
                            >
                                <circle cx="12" cy="12" r="9"/>

                                <path d="m8 12 3 3 5-6"/>
                            </svg>

                            <span class="text-sm text-blue-100/90">
                                {{ $feature }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <footer class="relative mt-10 text-sm text-blue-200/60">
                Sistem Informasi Inventaris
            </footer>
        </aside>

        {{-- Right form panel --}}
        <section
            class="flex min-h-screen items-center justify-center
                   bg-white px-6 py-10 sm:px-10 lg:px-16"
        >
            <div class="w-full max-w-md">

                {{-- Mobile branding --}}
                <div class="mb-10 lg:hidden">
                    <x-auth.brand />
                </div>

                {{-- Page content --}}
                @yield('content')

                <footer
                    class="mt-10 border-t border-slate-200 pt-6
                           text-center text-xs text-slate-400"
                >
                    &copy; {{ now()->year }} {{ config('app.name') }}.
                </footer>
            </div>
        </section>

    </main>

</body>
</html>
