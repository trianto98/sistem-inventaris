@extends('layouts.app')

@section('title', 'Dashboard')

@section('breadcrumb')

    <span class="text-app-muted">
        Beranda
    </span>

    <span class="mx-2" aria-hidden="true">/</span>

    <span
        class="font-medium text-app-text"
        aria-current="page"
    >
        Dashboard
    </span>

@endsection

@section('content')

    {{-- Page heading --}}
    <div class="mb-8 space-y-2">

        <h1 class="text-2xl font-bold tracking-tight
                text-app-text sm:text-3xl">
            {{ match (true) {
                $user->isSuperadmin() => 'Dashboard Superadmin',
                $user->isAdmin() => 'Dashboard Admin',
                $user->isUser() => 'Dashboard User',
                default => 'Dashboard',
            } }}
        </h1>

        <p class="text-sm text-app-muted">
            Selamat datang di {{ config('app.name') }}.
        </p>

    </div>

    {{-- Welcome card --}}
    <section
        class="rounded-xl border border-app-border
               bg-app-surface p-6 shadow-sm
               sm:p-8"
    >

        <div class="mb-5 flex size-14 items-center
                    justify-center rounded-xl
                    bg-blue-50 text-brand-blue">

            <svg
                viewBox="0 0 24 24"
                class="size-7"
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

        </div>

        <h2 class="wrap-break-word text-xl
                   font-semibold text-app-text">
            Selamat datang, {{ $user->name }}!
        </h2>

        <p class="mt-3 max-w-2xl text-sm
                  leading-relaxed text-app-muted">
            Akun kamu aktif. Kamu dapat menggunakan
            sistem inventaris sesuai dengan hak akses
            yang diberikan.
        </p>

        {{-- Account summary --}}
        <dl class="mt-6 grid gap-5 border-t
                   border-app-border pt-6
                   sm:grid-cols-2 lg:grid-cols-3">

            <div class="space-y-2">

                <dt class="text-xs font-medium text-app-muted">
                    Role pengguna
                </dt>

                <dd class="text-sm font-semibold text-app-text">
                    {{ $user->role?->display_name ?? '-' }}
                </dd>

            </div>

            <div class="space-y-2">

                <dt class="text-xs font-medium text-app-muted">
                    Status akun
                </dt>

                <dd>
                    <x-ui.account-status :status="$user->status" />
                </dd>

            </div>

            <div class="min-w-0 space-y-2">

                <dt class="text-xs font-medium text-app-muted">
                    Departemen
                </dt>

                <dd class="wrap-break-word text-sm
                           font-semibold text-app-text">
                    {{ $user->department ?? '-' }}
                </dd>

            </div>

        </dl>

    </section>

    @if ($user->isSuperadmin() && $dashboard !== null)

        @include('dashboard.superadmin')

    @elseif ($user->isAdmin() && $dashboard !== null)

        @include('dashboard.admin')

    @elseif ($user->isUser() && $dashboard !== null)

        @include('dashboard.user')

    @else


        <div class="mt-6 flex items-start gap-3
                    rounded-xl border border-blue-200
                    bg-blue-50 p-4 text-sm text-blue-800">

            <svg
                viewBox="0 0 24 24"
                class="size-5 shrink-0"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                aria-hidden="true"
            >
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5"/>
                <path d="M12 7h.01"/>
            </svg>

            <div>
                <p class="font-semibold">
                    Informasi pengembangan
                </p>

                <p class="mt-1 leading-relaxed">
                    Statistik inventaris dan fitur dashboard
                    akan tersedia pada tahap pengembangan
                    berikutnya.
                </p>
            </div>

        </div>

    @endif


@endsection
