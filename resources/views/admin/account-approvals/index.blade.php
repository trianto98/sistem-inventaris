@extends('layouts.admin')

@section('title', 'Persetujuan Registrasi')

@section('breadcrumb', 'Persetujuan Registrasi')

@section('content')

    {{-- Page heading --}}
    <div class="mb-8 space-y-2">

        <h1 class="text-2xl font-bold tracking-tight
                   text-slate-900 sm:text-3xl">
            Persetujuan Registrasi
        </h1>

        <p class="text-sm text-slate-500">
            Tinjau dan kelola pengajuan akun pengguna baru.
        </p>

    </div>

    {{-- Summary cards --}}
    <div class="mb-8 grid gap-4 sm:grid-cols-3">

        <div class="rounded-xl border border-slate-200
                    bg-white p-5 shadow-sm">

            <p class="text-sm font-medium text-slate-500">
                Menunggu Persetujuan
            </p>

            <p class="mt-3 text-3xl font-bold text-amber-600">
                {{ $counts['pending'] }}
            </p>

            <p class="mt-2 text-xs text-slate-400">
                Pengajuan belum diproses
            </p>

        </div>

        <div class="rounded-xl border border-slate-200
                    bg-white p-5 shadow-sm">

            <p class="text-sm font-medium text-slate-500">
                Pengguna Aktif
            </p>

            <p class="mt-3 text-3xl font-bold text-green-600">
                {{ $counts['active'] }}
            </p>

            <p class="mt-2 text-xs text-slate-400">
                Memiliki akses sistem
            </p>

        </div>

        <div class="rounded-xl border border-slate-200
                    bg-white p-5 shadow-sm">

            <p class="text-sm font-medium text-slate-500">
                Registrasi Ditolak
            </p>

            <p class="mt-3 text-3xl font-bold text-red-600">
                {{ $counts['rejected'] }}
            </p>

            <p class="mt-2 text-xs text-slate-400">
                Pengajuan tidak disetujui
            </p>

        </div>

    </div>

    {{-- Registration list --}}
    <section class="overflow-hidden rounded-xl
                    border border-slate-200 bg-white shadow-sm">

        {{-- Search --}}
        <div class="border-b border-slate-200 p-5">

            <form
                method="GET"
                action="{{ route('admin.account-approvals.index') }}"
                class="flex flex-col gap-3 sm:flex-row"
            >

                <input
                    type="hidden"
                    name="status"
                    value="{{ $status }}"
                >

                <label for="search" class="sr-only">
                    Cari pengguna
                </label>

                <input
                    type="search"
                    id="search"
                    name="search"
                    value="{{ $search }}"
                    maxlength="100"
                    placeholder="Cari nama, email, atau departemen..."
                    class="min-w-0 flex-1 rounded-lg
                           border border-slate-300 px-4 py-2.5
                           text-sm outline-none
                           focus:border-brand-blue
                           focus:ring-4 focus:ring-blue-100"
                >

                <button
                    type="submit"
                    class="rounded-lg bg-brand-blue
                           px-5 py-2.5 text-sm font-semibold
                           text-white hover:bg-brand-blue-dark"
                >
                    Cari
                </button>

                @if ($search !== '')
                    <a
                        href="{{ route(
                            'admin.account-approvals.index',
                            ['status' => $status]
                        ) }}"
                        class="rounded-lg border border-slate-300
                               px-5 py-2.5 text-center text-sm
                               font-medium text-slate-600
                               hover:bg-slate-50"
                    >
                        Reset
                    </a>
                @endif

            </form>
        </div>

        {{-- Status filters --}}
        <nav class="flex flex-wrap gap-2
                    border-b border-slate-200 p-4"
             aria-label="Filter status registrasi">

            @foreach ([
                'pending' => 'Menunggu',
                'active' => 'Aktif',
                'rejected' => 'Ditolak',
            ] as $key => $label)

                <a
                    href="{{ route(
                        'admin.account-approvals.index',
                        [
                            'status' => $key,
                            'search' => $search,
                        ]
                    ) }}"
                    @if ($status === $key)
                        aria-current="page"
                    @endif
                    @class([
                        'rounded-lg px-4 py-2 text-sm font-medium',
                        'bg-blue-100 text-blue-700'
                            => $status === $key,
                        'text-slate-600 hover:bg-slate-100'
                            => $status !== $key,
                    ])
                >
                    {{ $label }} ({{ $counts[$key] }})
                </a>

            @endforeach

        </nav>

        {{-- User records --}}
        <div class="divide-y divide-slate-200">

            @forelse ($users as $user)

                <article class="p-5 sm:p-6">

                    <div class="flex flex-wrap items-start
                                justify-between gap-4">

                        <div class="flex min-w-0 items-start gap-4">

                            <div class="flex size-12 shrink-0
                                        items-center justify-center
                                        rounded-full bg-blue-100
                                        font-bold text-blue-700">

                                {{ mb_strtoupper(
                                    mb_substr($user->name, 0, 1)
                                ) }}

                            </div>

                            <div class="min-w-0 space-y-1">

                                <h2 class="wrap-break-word
                                           font-semibold text-slate-900">
                                    {{ $user->name }}
                                </h2>

                                <p class="wrap-break-word
                                          text-sm text-slate-500">
                                    {{ $user->email }}
                                </p>

                                <p class="text-sm text-slate-500">
                                    {{ $user->department ?? 'Departemen belum diisi' }}
                                </p>

                                <p class="text-xs text-slate-400">
                                    Telepon: {{ $user->phone ?? '-' }}
                                </p>

                                <p class="text-xs text-slate-400">
                                    Mendaftar:
                                    {{ $user->created_at?->translatedFormat('d F Y, H:i') }}
                                </p>

                            </div>

                        </div>

                        <x-ui.account-status :status="$user->status" />

                    </div>

                    @if ($user->status === 'pending')

                        <form
                            method="POST"
                            action="{{ route(
                                'admin.account-approvals.update',
                                $user
                            ) }}"
                            class="mt-5 space-y-4 rounded-lg
                                   border border-slate-200
                                   bg-slate-50 p-4"
                        >
                            @csrf
                            @method('PATCH')

                            <div class="space-y-2">

                                <label
                                    for="notes-{{ $user->id }}"
                                    class="block text-sm font-medium
                                           text-slate-700"
                                >
                                    Catatan keputusan
                                </label>

                                <textarea
                                    id="notes-{{ $user->id }}"
                                    name="notes"
                                    rows="3"
                                    maxlength="1000"
                                    placeholder="Masukkan catatan persetujuan atau alasan penolakan..."
                                    class="block w-full rounded-lg
                                           border border-slate-300
                                           bg-white px-3 py-2
                                           text-sm outline-none
                                           focus:border-brand-blue
                                           focus:ring-4 focus:ring-blue-100"
                                ></textarea>

                                <p class="text-xs text-slate-500">
                                    Opsional untuk persetujuan.
                                    Wajib diisi apabila akun ditolak.
                                </p>

                            </div>

                            <div class="grid gap-3 sm:grid-cols-2">

                                <button
                                    type="submit"
                                    name="decision"
                                    value="approved"
                                    data-confirm="Setujui registrasi pengguna ini?"
                                    class="rounded-lg bg-green-700
                                           px-4 py-3 text-sm
                                           font-semibold text-white
                                           hover:bg-green-800"
                                >
                                    Setujui akun
                                </button>

                                <button
                                    type="submit"
                                    name="decision"
                                    value="rejected"
                                    data-confirm="Tolak registrasi pengguna ini?"
                                    class="rounded-lg border
                                           border-red-300 bg-white
                                           px-4 py-3 text-sm
                                           font-semibold text-red-700
                                           hover:bg-red-50"
                                >
                                    Tolak akun
                                </button>

                            </div>

                        </form>

                    @elseif ($user->status === 'active')

                        <div class="mt-4 rounded-lg bg-green-50
                                    p-4 text-sm text-green-800">

                            <p>
                                Disetujui oleh:
                                <strong>
                                    {{ $user->approver?->name ?? '-' }}
                                </strong>
                            </p>

                            <p class="mt-1 text-xs">
                                {{ $user->approved_at?->translatedFormat('d F Y, H:i') ?? '-' }}
                            </p>

                        </div>

                    @elseif ($user->status === 'rejected')

                        <div class="mt-4 rounded-lg bg-red-50
                                    p-4 text-sm text-red-800">

                            <p class="font-semibold">
                                Alasan penolakan
                            </p>

                            <p class="mt-1 wrap-break-word whitespace-pre-line">
                                {{ $user->rejection_reason ?? '-' }}
                            </p>

                        </div>

                    @endif

                </article>

            @empty

                <div class="px-6 py-16 text-center">

                    <svg
                        viewBox="0 0 24 24"
                        class="mx-auto mb-4 size-12 text-slate-300"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                    </svg>

                    <h2 class="font-semibold text-slate-700">
                        Tidak ada pengguna
                    </h2>

                    <p class="mt-2 text-sm text-slate-500">
                        Tidak ada pengajuan yang sesuai
                        dengan filter atau pencarian.
                    </p>

                </div>

            @endforelse

        </div>

        {{-- Pagination --}}
        @if ($users->hasPages())
            <div class="border-t border-slate-200 p-5">
                {{ $users->links() }}
            </div>
        @endif

        <div class="border-t border-slate-200
                    px-5 py-4 text-xs text-slate-500">

            Total {{ $users->total() }} pengguna

        </div>

    </section>

@endsection
