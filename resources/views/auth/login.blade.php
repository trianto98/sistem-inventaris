@extends('layouts.auth')

@section('title', 'Masuk')

@section('content')

    <div class="mb-8 space-y-2">
        <h1
            class="text-3xl font-bold tracking-tight
                   text-slate-900 sm:text-4xl"
        >
            Selamat datang
        </h1>

        <p class="text-sm leading-relaxed text-slate-500">
            Masuk untuk melanjutkan ke akun kamu.
        </p>
    </div>

    @if (session('success'))
        <div
            role="status"
            class="mb-6 rounded-lg border border-green-200
                   bg-green-50 p-4 text-sm text-green-700"
        >
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div
            role="alert"
            class="mb-6 rounded-lg border border-red-200
                   bg-red-50 p-4 text-sm text-red-700"
        >
            {{ session('error') }}
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('login.store') }}"
        class="space-y-6"
    >
        @csrf

        <x-auth.input
            name="email"
            label="Alamat email"
            type="email"
            placeholder="nama@example.com"
            autocomplete="username"
            required
            autofocus
        />

        <x-auth.password
            name="password"
            label="Password"
            autocomplete="current-password"
        />

        <x-auth.button>
            Masuk
        </x-auth.button>
    </form>

    <div class="mt-8 text-center">
        <p class="text-sm text-slate-500">
            Belum memiliki akun?

            <a
                href="{{ route('register') }}"
                class="font-semibold text-brand-blue
                       hover:text-brand-blue-dark
                       hover:underline"
            >
                Daftar sekarang
            </a>
        </p>
    </div>

    <div
        class="mt-8 flex items-start gap-3 rounded-lg
               border border-slate-200 bg-slate-50 p-4"
    >
        <svg
            viewBox="0 0 24 24"
            class="size-5 shrink-0 text-slate-400"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            aria-hidden="true"
        >
            <path d="m12 3 8 3v6c0 5-8 9-8 9s-8-4-8-9V6l8-3Z"/>

            <path d="m9 12 2 2 4-5"/>
        </svg>

        <p class="text-xs leading-relaxed text-slate-500">
            Akses sistem hanya diberikan kepada pengguna
            yang telah mendapatkan persetujuan Administrator.
        </p>
    </div>

@endsection
