@extends('layouts.app')

@section('title', 'Profil saya')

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
        Profil saya
    </span>

@endsection

@section('content')

    @php
        $initial = mb_strtoupper(
            mb_substr(trim($user->name), 0, 1)
        );

        $minimumPassword = config(
            'password-policy.min_length',
            8
        );

        $profileErrors = $errors->getBag('profile');

        $passwordErrors = $errors->getBag('password');

        $inputClass = 'block w-full rounded-lg
            border border-app-border bg-white
            px-3 py-2.5 text-sm text-app-text
            placeholder:text-slate-400
            focus:border-brand-blue
            focus:outline-2
            focus:outline-brand-blue';

        $profileFields = [
            [
                'name' => 'name',
                'label' => 'Nama lengkap',
                'type' => 'text',
                'maxlength' => 255,
                'autocomplete' => 'name',
                'required' => true,
            ],
            [
                'name' => 'email',
                'label' => 'Alamat email',
                'type' => 'email',
                'maxlength' => 255,
                'autocomplete' => 'email',
                'required' => true,
            ],
            [
                'name' => 'phone',
                'label' => 'Nomor telepon',
                'type' => 'tel',
                'maxlength' => 30,
                'autocomplete' => 'tel',
                'required' => false,
            ],
            [
                'name' => 'department',
                'label' => 'Departemen',
                'type' => 'text',
                'maxlength' => 100,
                'autocomplete' => 'organization',
                'required' => false,
            ],
        ];

        $passwordFields = [
            [
                'name' => 'current_password',
                'id' => 'security-current-password',
                'label' => 'Password saat ini',
                'autocomplete' => 'current-password',
            ],
            [
                'name' => 'password',
                'id' => 'security-new-password',
                'label' => 'Password baru',
                'autocomplete' => 'new-password',
            ],
            [
                'name' => 'password_confirmation',
                'id' => 'security-password-confirmation',
                'label' => 'Konfirmasi password baru',
                'autocomplete' => 'new-password',
            ],
        ];
    @endphp

    <div id="profile-page" class="space-y-6">

        {{-- Page heading --}}
        <div class="space-y-2">

            <x-ui.page-heading
                title="Profil saya"
                description="Kelola informasi pribadi dan keamanan akun."
            />

            <p class="text-sm text-app-muted">
                Kelola informasi pribadi dan keamanan akun.
            </p>

        </div>

        {{-- Account summary --}}
        <x-ui.card id="profile-summary">

            <div class="flex flex-col items-start gap-5
                        sm:flex-row sm:items-center">

                <div
                    class="flex size-20 shrink-0 items-center
                           justify-center rounded-full
                           bg-blue-100 text-3xl font-bold
                           text-brand-blue-dark"
                    aria-hidden="true"
                >
                    {{ $initial }}
                </div>

                <div class="min-w-0 flex-1">

                    <h2 class="wrap-break-word text-xl
                               font-bold text-app-text">
                        {{ $user->name }}
                    </h2>

                    <p class="mt-1 wrap-break-word
                              text-sm text-app-muted">
                        {{ $user->email }}
                    </p>

                    <div class="mt-3 flex flex-wrap
                                items-center gap-3">

                        <x-ui.account-status
                            :status="$user->status"
                        />

                        <span class="rounded-full bg-blue-50
                                     px-3 py-1 text-xs
                                     font-medium text-brand-blue-dark">

                            {{ $user->role?->display_name ?? '-' }}

                        </span>

                    </div>

                </div>

            </div>

            <dl class="mt-6 grid gap-5
                       border-t border-app-border
                       pt-5 sm:grid-cols-2 xl:grid-cols-3">

                <div>

                    <dt class="text-xs text-app-muted">
                        Departemen
                    </dt>

                    <dd class="mt-1 wrap-break-word
                               text-sm font-medium text-app-text">
                        {{ $user->department ?? '-' }}
                    </dd>

                </div>

                <div>

                    <dt class="text-xs text-app-muted">
                        Terdaftar sejak
                    </dt>

                    <dd class="mt-1 text-sm
                               font-medium text-app-text">
                        {{ $user->created_at->translatedFormat('d F Y') }}
                    </dd>

                </div>

                <div>

                    <dt class="text-xs text-app-muted">
                        Akun disetujui pada
                    </dt>

                    <dd class="mt-1 text-sm
                               font-medium text-app-text">

                        {{ $user->approved_at
                            ?->translatedFormat('d F Y') ?? '-' }}

                    </dd>

                </div>

            </dl>

        </x-ui.card>

        <div class="grid min-w-0 items-start
                    gap-6 xl:grid-cols-2">

            {{-- Personal information --}}
            <x-ui.card
                id="profile-information"
                title="Informasi pribadi"
                description="Perbarui informasi yang terkait dengan akun kamu."
            >

                <form
                    id="profile-update-form"
                    method="POST"
                    action="{{ route('profile.update') }}"
                    class="space-y-5"
                >

                    @csrf
                    @method('PATCH')

                    @if ($profileErrors->any())

                        <div
                            role="alert"
                            class="rounded-lg border border-red-200
                                   bg-red-50 p-3 text-sm text-red-700"
                        >
                            Periksa kembali informasi
                            profil yang kamu masukkan.
                        </div>

                    @endif

                    @foreach ($profileFields as $field)

                        @php
                            $fieldName = $field['name'];

                            $fieldError = $profileErrors
                                ->first($fieldName);
                        @endphp

                        <div class="space-y-2">

                            <label
                                for="profile-{{ $fieldName }}"
                                class="block text-sm font-medium
                                       text-app-text"
                            >
                                {{ $field['label'] }}

                                @if ($field['required'])
                                    <span class="text-red-600">*</span>
                                @endif

                            </label>

                            <input
                                id="profile-{{ $fieldName }}"
                                name="{{ $fieldName }}"
                                type="{{ $field['type'] }}"
                                value="{{ old($fieldName, $user->{$fieldName}) }}"
                                maxlength="{{ $field['maxlength'] }}"
                                autocomplete="{{ $field['autocomplete'] }}"
                                class="{{ $inputClass }}"
                                @required($field['required'])

                                @if ($fieldError)
                                    aria-invalid="true"
                                    aria-describedby="profile-{{ $fieldName }}-error"
                                @endif
                            >

                            @if ($fieldError)

                                <p
                                    id="profile-{{ $fieldName }}-error"
                                    class="text-xs text-red-700"
                                >
                                    {{ $fieldError }}
                                </p>

                            @endif

                        </div>

                    @endforeach

                    {{-- Current password confirmation --}}
                    <div class="space-y-2
                                border-t border-app-border pt-5">

                        <label
                            for="profile-current-password"
                            class="block text-sm font-medium
                                   text-app-text"
                        >
                            Password saat ini
                            <span class="text-red-600">*</span>
                        </label>

                        <input
                            id="profile-current-password"
                            name="current_password"
                            type="password"
                            autocomplete="current-password"
                            class="{{ $inputClass }}"
                            placeholder="Masukkan password saat ini"
                            required

                            @if ($profileErrors->has('current_password'))
                                aria-invalid="true"
                                aria-describedby="profile-current-password-error"
                            @endif
                        >

                        @if ($profileErrors->has('current_password'))

                            <p
                                id="profile-current-password-error"
                                class="text-xs text-red-700"
                            >
                                {{ $profileErrors->first('current_password') }}
                            </p>

                        @endif

                        <p class="text-xs leading-relaxed
                                  text-app-muted">
                            Password saat ini diperlukan untuk
                            mengonfirmasi perubahan profil.
                        </p>

                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center
                               justify-center rounded-lg
                               bg-brand-blue px-4 py-3
                               text-sm font-semibold text-white
                               transition-colors
                               hover:bg-brand-blue-dark
                               focus-visible:outline-2
                               focus-visible:outline-offset-2
                               focus-visible:outline-brand-blue
                               sm:w-auto"
                    >
                        Simpan perubahan
                    </button>

                </form>

            </x-ui.card>

            {{-- Account security --}}
            <x-ui.card
                id="profile-security"
                title="Keamanan akun"
                description="Ubah password untuk melindungi akun kamu."
            >

                <form
                    id="password-update-form"
                    method="POST"
                    action="{{ route('profile.password.update') }}"
                    class="space-y-5"
                >

                    @csrf
                    @method('PATCH')

                    @if ($passwordErrors->any())

                        <div
                            role="alert"
                            class="rounded-lg border border-red-200
                                   bg-red-50 p-3 text-sm text-red-700"
                        >
                            Periksa kembali informasi
                            password yang kamu masukkan.
                        </div>

                    @endif

                    @foreach ($passwordFields as $field)

                        @php
                            $fieldError = $passwordErrors
                                ->first($field['name']);
                        @endphp

                        <div class="space-y-2">

                            <label
                                for="{{ $field['id'] }}"
                                class="block text-sm
                                       font-medium text-app-text"
                            >
                                {{ $field['label'] }}
                                <span class="text-red-600">*</span>
                            </label>

                            <div class="relative">

                                <input
                                    id="{{ $field['id'] }}"
                                    name="{{ $field['name'] }}"
                                    type="password"
                                    autocomplete="{{ $field['autocomplete'] }}"
                                    class="{{ $inputClass }} pr-20"
                                    required

                                    @if ($field['name'] !== 'current_password')
                                        minlength="{{ $minimumPassword }}"
                                    @endif

                                    @if ($fieldError)
                                        aria-invalid="true"
                                        aria-describedby="{{ $field['id'] }}-error"
                                    @endif
                                >

                                <button
                                    type="button"
                                    data-password-toggle
                                    data-password-target="{{ $field['id'] }}"
                                    aria-controls="{{ $field['id'] }}"
                                    aria-pressed="false"
                                    class="absolute inset-y-0 right-3
                                           text-xs font-medium
                                           text-brand-blue
                                           hover:underline"
                                >
                                    Lihat
                                </button>

                            </div>

                            @if ($fieldError)

                                <p
                                    id="{{ $field['id'] }}-error"
                                    class="text-xs text-red-700"
                                >
                                    {{ $fieldError }}
                                </p>

                            @endif

                        </div>

                    @endforeach

                    <div class="space-y-2 rounded-lg
                                bg-slate-50 p-4">

                        <p class="text-sm font-medium text-app-text">
                            Persyaratan password
                        </p>

                        <ul class="list-disc space-y-1
                                   pl-5 text-xs leading-relaxed
                                   text-app-muted">

                            <li>
                                Minimal {{ $minimumPassword }} karakter.
                            </li>

                            <li>
                                Maksimal
                                {{ config('password-policy.max_bytes', 72) }}
                                byte.
                            </li>

                            <li>
                                Berbeda dari password saat ini.
                            </li>

                            <li>
                                Konfirmasi password harus sesuai.
                            </li>

                        </ul>

                    </div>

                    <div class="rounded-lg border
                                border-blue-200 bg-blue-50
                                p-4 text-xs leading-relaxed
                                text-blue-800">

                        Setelah password diubah, sesi login
                        pada perangkat lain akan dihapus.
                        Kamu tetap dapat menggunakan
                        perangkat ini.

                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center
                               justify-center rounded-lg
                               bg-brand-blue px-4 py-3
                               text-sm font-semibold text-white
                               transition-colors
                               hover:bg-brand-blue-dark
                               focus-visible:outline-2
                               focus-visible:outline-offset-2
                               focus-visible:outline-brand-blue
                               sm:w-auto"
                    >
                        Ubah password
                    </button>

                </form>

            </x-ui.card>

        </div>

    </div>

@endsection
