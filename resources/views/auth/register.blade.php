@extends('layouts.auth')

@section('title', 'Daftar')

@section('content')

    <div class="mb-8 space-y-2">
        <h1 class="text-3xl font-bold tracking-tight
                   text-slate-900 sm:text-4xl">
            Buat akun baru
        </h1>

        <p class="text-sm leading-relaxed text-slate-500">
            Lengkapi informasi berikut untuk mendaftar
            ke sistem inventaris.
        </p>
    </div>

    <div class="mb-6 rounded-lg border border-blue-200
                bg-blue-50 p-4">
        <div class="flex items-start gap-3">

            <svg
                viewBox="0 0 24 24"
                class="size-5 shrink-0 text-brand-blue"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                aria-hidden="true"
            >
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 11v5"/>
                <path d="M12 8h.01"/>
            </svg>

            <div class="space-y-1">
                <p class="text-sm font-semibold text-blue-900">
                    Persetujuan akun
                </p>

                <p class="text-xs leading-relaxed text-blue-800">
                    Akun kamu akan aktif setelah mendapatkan
                    persetujuan Administrator.
                </p>
            </div>
        </div>
    </div>

    <form
        method="POST"
        action="{{ route('register.store') }}"
        class="space-y-5"
    >
        @csrf

        <x-auth.input
            name="name"
            label="Nama lengkap"
            placeholder="Masukkan nama lengkap"
            autocomplete="name"
            maxlength="255"
            required
            autofocus
        />

        <x-auth.input
            name="email"
            label="Alamat email"
            type="email"
            placeholder="nama@example.com"
            autocomplete="email"
            maxlength="255"
            required
        />

        <x-auth.input
            name="phone"
            label="Nomor telepon (opsional)"
            type="tel"
            placeholder="08xxxxxxxxxx"
            autocomplete="tel"
            maxlength="30"
        />

        <x-auth.input
            name="department"
            label="Departemen (opsional)"
            placeholder="Nama departemen atau bagian"
            autocomplete="organization-title"
            maxlength="100"
        />

        <div class="border-t border-slate-200 pt-5">
            <p class="mb-4 text-sm font-semibold text-slate-700">
                Keamanan akun
            </p>

            <div class="space-y-5">

                <div class="space-y-2">
                    <x-auth.password
                        name="password"
                        label="Password"
                        placeholder="Buat password"
                        autocomplete="new-password"
                    />

                    <p class="text-xs leading-relaxed text-slate-500">
                        Gunakan minimal 12 karakter dan password
                        yang tidak digunakan pada akun lain.
                        Maksimal 72 byte.
                    </p>
                </div>

                <x-auth.password
                    name="password_confirmation"
                    label="Konfirmasi password"
                    placeholder="Ulangi password"
                    autocomplete="new-password"
                />

            </div>
        </div>

        <p class="text-xs text-slate-500">
            Kolom dengan tanda
            <span class="text-red-500">*</span>
            wajib diisi.
        </p>

        <x-auth.button>
            Daftar sekarang
        </x-auth.button>

    </form>

    <div class="mt-8 text-center">
        <p class="text-sm text-slate-500">
            Sudah memiliki akun?

            <a
                href="{{ route('login') }}"
                class="font-semibold text-brand-blue
                       hover:text-brand-blue-dark
                       hover:underline"
            >
                Masuk
            </a>
        </p>
    </div>

@endsection
