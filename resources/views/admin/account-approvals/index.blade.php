@extends('layouts.app')

@section('title', 'Persetujuan Akun')

@section('breadcrumb')

    <a
        href="{{ route('dashboard') }}"
        class="hover:text-brand-blue hover:underline"
    >
        Beranda
    </a>

    <span class="mx-2" aria-hidden="true">/</span>

    <span
        class="font-medium text-app-text"
        aria-current="page"
    >
        Persetujuan Akun
    </span>

@endsection

@section('content')

    @php
        $filters = [
            'pending' => 'Menunggu persetujuan',
            'active' => 'Aktif',
            'rejected' => 'Ditolak',
        ];

        $oldTarget = old('approval_target');

        $oldTarget = is_scalar($oldTarget)
            ? (string) $oldTarget
            : '';

        $oldNotes = old('notes', '');

        $oldNotes = is_string($oldNotes)
            ? $oldNotes
            : '';
    @endphp

    <div id="account-approval-page" class="space-y-6">

        {{-- Page heading --}}
        <x-ui.page-heading
            title="Persetujuan Registrasi"
            description="Kelola persetujuan akun pengguna Sistem Inventaris."
        />

        {{-- Account statistics --}}
        <section
            id="account-approval-statistics"
            aria-label="Ringkasan registrasi"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
        >

            <x-ui.stat-card
                id="approval-stat-pending"
                label="Menunggu persetujuan"
                :value="$counts['pending']"
                description="Registrasi membutuhkan pemeriksaan"
                tone="amber"
            >
                <x-slot:icon>
                    <svg
                        viewBox="0 0 24 24"
                        class="size-6"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    </svg>
                </x-slot:icon>
            </x-ui.stat-card>

            <x-ui.stat-card
                id="approval-stat-active"
                label="Akun aktif"
                :value="$counts['active']"
                description="Pengguna dengan status aktif"
                tone="green"
            >
                <x-slot:icon>
                    <svg
                        viewBox="0 0 24 24"
                        class="size-6"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
                        <path d="m17 11 2 2 4-4"/>
                    </svg>
                </x-slot:icon>
            </x-ui.stat-card>

            <x-ui.stat-card
                id="approval-stat-rejected"
                label="Registrasi ditolak"
                :value="$counts['rejected']"
                description="Pengajuan akun yang tidak disetujui"
                tone="red"
            >
                <x-slot:icon>
                    <svg
                        viewBox="0 0 24 24"
                        class="size-6"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
                        <path d="m17 9 5 5m0-5-5 5"/>
                    </svg>
                </x-slot:icon>
            </x-ui.stat-card>

        </section>

        {{-- Account approval information --}}
        <x-ui.alert
            tone="info"
            title="Informasi persetujuan"
        >
            Hanya registrasi pengguna biasa yang dapat diproses
            melalui halaman ini. Akun yang disetujui dapat
            mengakses sistem, sedangkan akun yang ditolak
            tidak memperoleh akses operasional.
        </x-ui.alert>

        {{-- Approval list --}}
        <section
            id="account-approval-list"
            class="min-w-0 overflow-hidden rounded-xl
                   border border-app-border
                   bg-app-surface shadow-sm"
        >

            {{-- Search and filter --}}
            <div class="space-y-4 border-b
                        border-app-border p-4 sm:p-6">

                <form
                    id="account-approval-search-form"
                    method="GET"
                    action="{{ route('admin.account-approvals.index') }}"
                    class="flex flex-wrap items-end gap-3"
                >

                    <input
                        type="hidden"
                        name="status"
                        value="{{ $status }}"
                    >

                    <div class="min-w-0 flex-1 basis-56">

                        <x-ui.input
                            id="approval-search"
                            name="search"
                            label="Cari pengguna"
                            type="search"
                            :value="$search"
                            placeholder="Nama, email, atau departemen..."
                            maxlength="100"
                        />

                    </div>

                    <x-ui.button type="submit">

                        <svg
                            viewBox="0 0 24 24"
                            class="size-4"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.7"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <circle cx="11" cy="11" r="7"/>
                            <path d="m16 16 5 5"/>
                        </svg>

                        Cari

                    </x-ui.button>

                    @if (filled($search))

                        <x-ui.button
                            variant="secondary"
                            :href="route(
                                'admin.account-approvals.index',
                                ['status' => $status]
                            )"
                        >
                            Reset
                        </x-ui.button>

                    @endif

                </form>

                <nav
                    aria-label="Filter status registrasi"
                    class="flex flex-wrap items-center gap-2"
                >

                    @foreach ($filters as $key => $label)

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
                                'inline-flex items-center gap-2',
                                'rounded-lg px-3 py-2 text-sm font-medium',
                                'transition-colors',
                                'focus-visible:outline-2',
                                'focus-visible:outline-offset-2',
                                'focus-visible:outline-brand-blue',
                                'bg-brand-blue text-white'
                                    => $status === $key,
                                'text-slate-600 hover:bg-slate-100'
                                    => $status !== $key,
                            ])
                        >
                            {{ $label }}

                            <span @class([
                                'rounded-full px-2 py-0.5',
                                'text-xs tabular-nums',
                                'bg-white/20'
                                    => $status === $key,
                                'bg-slate-100 text-slate-600'
                                    => $status !== $key,
                            ])>
                                {{ number_format(
                                    $counts[$key],
                                    0, ',', '.'
                                ) }}
                            </span>

                        </a>

                    @endforeach

                </nav>

            </div>

            {{-- Registration records --}}
            <div class="divide-y divide-app-border">

                @forelse ($users as $account)

                    <article
                        id="approval-account-{{ $account->id }}"
                        class="min-w-0 p-4 sm:p-6"
                    >

                        {{-- Account identity --}}
                        <div class="flex flex-wrap items-start
                                    justify-between gap-4">

                            <div class="flex min-w-0 flex-1
                                        items-start gap-3">

                                <div
                                    class="flex size-12 shrink-0
                                           items-center justify-center
                                           rounded-full bg-blue-50
                                           text-lg font-semibold
                                           text-brand-blue"
                                    aria-hidden="true"
                                >
                                    {{ mb_strtoupper(
                                        mb_substr(
                                            trim($account->name),
                                            0,
                                            1
                                        )
                                    ) }}
                                </div>

                                <div class="min-w-0 space-y-1">

                                    <h2 class="wrap-break-word
                                               text-base font-semibold
                                               text-app-text">
                                        {{ $account->name }}
                                    </h2>

                                    <p class="wrap-break-word
                                              text-sm text-app-muted">
                                        {{ $account->email }}
                                    </p>

                                </div>

                            </div>

                            <x-ui.account-status
                                :status="$account->status"
                            />

                        </div>

                        {{-- Account details --}}
                        <dl class="mt-5 grid gap-4 rounded-lg
                                   bg-slate-50 p-4
                                   sm:grid-cols-2 xl:grid-cols-3">

                            <div>

                                <dt class="text-xs text-app-muted">
                                    Departemen
                                </dt>

                                <dd class="mt-1 wrap-break-word
                                           text-sm font-medium
                                           text-app-text">
                                    {{ $account->department ?? '-' }}
                                </dd>

                            </div>

                            <div>

                                <dt class="text-xs text-app-muted">
                                    Nomor telepon
                                </dt>

                                <dd class="mt-1 wrap-break-word
                                           text-sm font-medium
                                           text-app-text">
                                    {{ $account->phone ?? '-' }}
                                </dd>

                            </div>

                            <div>

                                <dt class="text-xs text-app-muted">
                                    Tanggal registrasi
                                </dt>

                                <dd class="mt-1 text-sm font-medium
                                           text-app-text">
                                    {{ $account->created_at
                                        ->translatedFormat(
                                            'd F Y, H:i'
                                        ) }}
                                </dd>

                            </div>

                        </dl>

                        {{-- Pending account actions --}}
                        @if ($account->status === 'pending')

                            <form
                                id="approval-form-{{ $account->id }}"
                                method="POST"
                                action="{{ route(
                                    'admin.account-approvals.update',
                                    $account
                                ) }}"
                                class="mt-5 space-y-4"
                            >

                                @csrf
                                @method('PATCH')

                                <input
                                    type="hidden"
                                    name="approval_target"
                                    value="{{ $account->id }}"
                                >

                                @php
                                    $isOldTarget =
                                        (string) $oldTarget
                                        === (string) $account->id;

                                    $notesError = $isOldTarget
                                        ? $errors->first('notes')
                                        : null;
                                @endphp

                                <div class="space-y-2">

                                    <label
                                        for="approval-notes-{{ $account->id }}"
                                        class="block text-sm font-medium
                                               text-app-text"
                                    >
                                        Catatan atau alasan penolakan
                                    </label>

                                    <textarea
                                        id="approval-notes-{{ $account->id }}"
                                        name="notes"
                                        rows="3"
                                        maxlength="1000"
                                        placeholder="Masukkan catatan..."
                                        aria-describedby="approval-notes-help-{{ $account->id }}{{ $notesError ? ' approval-notes-error-'.$account->id : '' }}"

                                        @if ($notesError)
                                            aria-invalid="true"
                                        @endif

                                        @class([
                                            'block w-full resize-y rounded-lg',
                                            'border bg-white px-3 py-2.5',
                                            'text-sm text-app-text',
                                            'placeholder:text-slate-400',
                                            'focus:outline-2',
                                            'focus:outline-brand-blue',
                                            'border-red-400'
                                                => filled($notesError),
                                            'border-app-border'
                                                => blank($notesError),
                                        ])
                                    >{{ $isOldTarget ? $oldNotes : '' }}</textarea>

                                    <p
                                        id="approval-notes-help-{{ $account->id }}"
                                        class="text-xs text-app-muted"
                                    >
                                        Catatan bersifat opsional
                                        untuk persetujuan, tetapi
                                        wajib diisi untuk penolakan.
                                    </p>

                                    @if ($notesError)

                                        <p
                                            id="approval-notes-error-{{ $account->id }}"
                                            class="text-xs text-red-700"
                                        >
                                            {{ $notesError }}
                                        </p>

                                    @endif

                                </div>

                                <div class="flex flex-wrap
                                            justify-end gap-3">

                                    <x-ui.button
                                        type="submit"
                                        variant="danger"
                                        name="decision"
                                        value="rejected"
                                        :data-confirm="'Tolak registrasi '.$account->name.'?'"
                                    >
                                        Tolak akun
                                    </x-ui.button>

                                    <x-ui.button
                                        type="submit"
                                        variant="success"
                                        name="decision"
                                        value="approved"
                                        :data-confirm="'Setujui registrasi '.$account->name.'?'"
                                    >
                                        Setujui akun
                                    </x-ui.button>

                                </div>

                            </form>

                        @elseif ($account->status === 'active')

                            <x-ui.alert
                                tone="success"
                                title="Akun telah disetujui"
                                class="mt-5"
                            >

                                <p>
                                    Disetujui oleh:
                                    {{ $account->approver?->name ?? '-' }}
                                </p>

                                <p class="mt-1">
                                    Waktu persetujuan:
                                    {{ $account->approved_at
                                        ?->translatedFormat(
                                            'd F Y, H:i'
                                        ) ?? '-' }}
                                </p>

                            </x-ui.alert>

                        @elseif ($account->status === 'rejected')

                            <x-ui.alert
                                tone="danger"
                                title="Registrasi ditolak"
                                class="mt-5"
                            >

                                <p class="whitespace-pre-wrap wrap-break-word">{{ $account->rejection_reason ?? 'Tidak ada alasan penolakan.' }}</p>

                            </x-ui.alert>

                        @endif

                    </article>

                @empty

                    <x-ui.empty-state
                        title="Tidak ada data pengguna"
                        description="Tidak ditemukan registrasi yang sesuai dengan filter atau pencarian."
                    />

                @endforelse

            </div>

            {{-- Pagination --}}
            @if ($users->hasPages())

                <div class="border-t border-app-border
                            p-4 sm:px-6">

                    {{ $users->links() }}

                </div>

            @endif

        </section>

    </div>

@endsection
