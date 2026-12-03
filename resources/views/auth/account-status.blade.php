@extends('layouts.auth')

@section('title', 'Status Akun')

@section('content')

    @php
        $statusContent = match ($user->status) {
            'pending' => [
                'title' => 'Menunggu Persetujuan',
                'description' => 'Registrasi kamu telah berhasil. '
                    .'Administrator akan meninjau akun sebelum '
                    .'memberikan akses ke sistem inventaris.',
            ],
            'rejected' => [
                'title' => 'Registrasi Ditolak',
                'description' => 'Pengajuan registrasi akun kamu '
                    .'belum dapat disetujui. Silakan hubungi '
                    .'Administrator untuk informasi lebih lanjut.',
            ],
            'inactive' => [
                'title' => 'Akun Dinonaktifkan',
                'description' => 'Akses akun kamu telah dinonaktifkan. '
                    .'Silakan hubungi Administrator untuk informasi '
                    .'mengenai aktivasi kembali.',
            ],
            default => [
                'title' => 'Akses Belum Tersedia',
                'description' => 'Status akun kamu belum dapat '
                    .'dikenali. Silakan hubungi Administrator.',
            ],
        };
    @endphp

    @if (session('success'))
        <div
            role="status"
            class="mb-6 rounded-lg border border-green-200
                   bg-green-50 p-4 text-sm text-green-700"
        >
            {{ session('success') }}
        </div>
    @endif

    {{-- Status heading --}}
    <div class="mb-8 space-y-4 text-center">

        <x-auth.status-icon :status="$user->status" />

        <h1 class="text-2xl font-bold tracking-tight
                   text-slate-900 sm:text-3xl">
            {{ $statusContent['title'] }}
        </h1>

        <p class="text-sm leading-relaxed text-slate-500">
            {{ $statusContent['description'] }}
        </p>

    </div>

    {{-- Account information --}}
    <div class="mb-6 overflow-hidden rounded-xl
                border border-slate-200 bg-slate-50">

        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-800">
                Informasi akun
            </h2>
        </div>

        <dl class="divide-y divide-slate-200 px-5">

            <div class="grid gap-1 py-4 sm:grid-cols-2">
                <dt class="text-sm text-slate-500">
                    Nama lengkap
                </dt>

                <dd class="min-w-0 wrap-break-word text-sm
                           font-medium text-slate-800 sm:text-right">
                    {{ $user->name }}
                </dd>
            </div>

            <div class="grid gap-1 py-4 sm:grid-cols-2">
                <dt class="text-sm text-slate-500">
                    Alamat email
                </dt>

                <dd class="min-w-0 wrap-break-word text-sm
                           font-medium text-slate-800 sm:text-right">
                    {{ $user->email }}
                </dd>
            </div>

            @if (filled($user->department))
                <div class="grid gap-1 py-4 sm:grid-cols-2">
                    <dt class="text-sm text-slate-500">
                        Departemen
                    </dt>

                    <dd class="min-w-0 wrap-break-word text-sm
                               font-medium text-slate-800 sm:text-right">
                        {{ $user->department }}
                    </dd>
                </div>
            @endif

            <div class="grid gap-1 py-4 sm:grid-cols-2">
                <dt class="text-sm text-slate-500">
                    Tanggal registrasi
                </dt>

                <dd class="text-sm font-medium
                           text-slate-800 sm:text-right">
                    {{ $user->created_at?->translatedFormat('d F Y') ?? '-' }}
                </dd>
            </div>

            <div class="grid items-center gap-2 py-4
                        sm:grid-cols-2">

                <dt class="text-sm text-slate-500">
                    Status akun
                </dt>

                <dd class="sm:text-right">
                    <x-ui.account-status :status="$user->status" />
                </dd>
            </div>

        </dl>
    </div>

    {{-- Pending account progress --}}
    @if ($user->status === 'pending')

        <div class="mb-6 space-y-4 rounded-xl
                    border border-slate-200 p-5">

            <h2 class="text-sm font-semibold text-slate-800">
                Proses aktivasi akun
            </h2>

            <div class="flex items-center gap-3">

                <span class="flex size-9 shrink-0 items-center
                             justify-center rounded-full
                             bg-green-100 text-green-700"
                      aria-hidden="true">
                    ✓
                </span>

                <div>
                    <p class="text-sm font-medium text-slate-800">
                        Registrasi akun
                    </p>

                    <p class="text-xs text-green-700">
                        Selesai
                    </p>
                </div>

            </div>

            <div class="flex items-center gap-3">

                <span class="flex size-9 shrink-0 items-center
                             justify-center rounded-full
                             bg-amber-100 text-amber-700"
                      aria-hidden="true">
                    2
                </span>

                <div>
                    <p class="text-sm font-medium text-slate-800">
                        Persetujuan Administrator
                    </p>

                    <p class="text-xs text-amber-700">
                        Sedang menunggu
                    </p>
                </div>

            </div>

            <div class="flex items-center gap-3">

                <span class="flex size-9 shrink-0 items-center
                             justify-center rounded-full
                             bg-slate-100 text-slate-500"
                      aria-hidden="true">
                    3
                </span>

                <div>
                    <p class="text-sm font-medium text-slate-500">
                        Akses sistem inventaris
                    </p>

                    <p class="text-xs text-slate-500">
                        Belum tersedia
                    </p>
                </div>

            </div>

        </div>

    @endif

    {{-- Rejection information --}}
    @if ($user->status === 'rejected')

        <div class="mb-6 rounded-xl border border-red-200
                    bg-red-50 p-5">

            <h2 class="mb-2 text-sm font-semibold text-red-800">
                Alasan penolakan
            </h2>

            <p class="wrap-break-word whitespace-pre-line
                      text-sm leading-relaxed text-red-700">
                {{ filled($user->rejection_reason)
                    ? $user->rejection_reason
                    : 'Alasan penolakan belum tersedia. Silakan hubungi Administrator.' }}
            </p>

        </div>

    @endif

    {{-- Account actions --}}
    <div class="space-y-3">

        <a
            href="{{ route('account.status') }}"
            class="inline-flex w-full items-center
                   justify-center gap-2 rounded-lg
                   bg-brand-blue px-4 py-3.5 text-sm
                   font-semibold text-white shadow-sm
                   transition hover:bg-brand-blue-dark
                   focus-visible:outline-2
                   focus-visible:outline-offset-2
                   focus-visible:outline-brand-blue"
        >
            <svg
                viewBox="0 0 24 24"
                class="size-4"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="M20 7v5h-5"/>
                <path d="M20 12a8 8 0 1 0-2 5.3"/>
            </svg>

            Periksa status akun
        </a>

        <form
            method="POST"
            action="{{ route('logout') }}"
        >
            @csrf

            <button
                type="submit"
                class="inline-flex w-full items-center
                       justify-center gap-2 rounded-lg
                       border border-slate-300 bg-white
                       px-4 py-3.5 text-sm font-semibold
                       text-slate-700 transition
                       hover:bg-slate-50
                       focus-visible:outline-2
                       focus-visible:outline-offset-2
                       focus-visible:outline-brand-blue"
            >
                <svg
                    viewBox="0 0 24 24"
                    class="size-4"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M10 4H5v16h5"/>
                    <path d="M10 12h11"/>
                    <path d="m17 8 4 4-4 4"/>
                </svg>

                Keluar dari akun
            </button>
        </form>

    </div>

    <p class="mt-6 text-center text-xs
              leading-relaxed text-slate-500">
        Apabila membutuhkan bantuan, silakan hubungi
        Administrator sistem inventaris.
    </p>

@endsection
