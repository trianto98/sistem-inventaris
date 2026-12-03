@php
    $currentUser = auth()->user();

    $initial = mb_strtoupper(
        mb_substr(trim($currentUser->name), 0, 1)
    );
@endphp

<details
    id="profile-dropdown"
    data-profile-dropdown
    class="group relative min-w-0"
>

    {{-- Profile toggle --}}
    <summary
        id="profile-toggle"
        aria-label="Menu akun"
        aria-controls="profile-panel"
        class="flex cursor-pointer list-none
               items-center gap-2 rounded-lg
               px-2 py-1.5 transition-colors
               hover:bg-slate-100
               focus-visible:outline-2
               focus-visible:outline-offset-2
               focus-visible:outline-brand-blue
               sm:gap-3"
    >

        {{-- Avatar --}}
        <div
            class="flex size-10 shrink-0
                   items-center justify-center
                   rounded-full bg-blue-100
                   text-sm font-bold
                   text-brand-blue-dark"
            aria-hidden="true"
        >
            {{ $initial }}
        </div>

        {{-- User information --}}
        <div class="hidden min-w-0 text-left sm:block">

            <p class="max-w-40 truncate text-sm
                      font-semibold text-app-text">
                {{ $currentUser->name }}
            </p>

            <p class="max-w-40 truncate
                      text-xs text-app-muted">
                {{ $currentUser->role?->display_name ?? '-' }}
            </p>

        </div>

        {{-- Chevron --}}
        <svg
            viewBox="0 0 24 24"
            class="size-4 shrink-0 text-slate-500
                   transition-transform
                   group-open:rotate-180
                   motion-reduce:transition-none"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="m6 9 6 6 6-6"/>
        </svg>

    </summary>

    {{-- Dropdown panel --}}
    <div
        id="profile-panel"
        class="absolute right-0 top-full z-30 mt-2
               w-72 max-w-[calc(100vw-2rem)]
               overflow-hidden rounded-xl
               border border-app-border
               bg-app-surface shadow-lg"
    >

        {{-- Account summary --}}
        <div class="space-y-3 border-b
                    border-app-border p-4">

            <div class="flex items-start gap-3">

                <div
                    class="flex size-11 shrink-0
                           items-center justify-center
                           rounded-full bg-blue-100
                           text-base font-bold
                           text-brand-blue-dark"
                    aria-hidden="true"
                >
                    {{ $initial }}
                </div>

                <div class="min-w-0 flex-1">

                    <p class="wrap-break-word text-sm
                              font-semibold text-app-text">
                        {{ $currentUser->name }}
                    </p>

                    <p class="mt-1 wrap-break-word
                              text-xs text-app-muted">
                        {{ $currentUser->email }}
                    </p>

                    <p class="mt-1 text-xs text-app-muted">
                        {{ $currentUser->role?->display_name ?? '-' }}
                    </p>

                </div>

            </div>

            <x-ui.account-status
                :status="$currentUser->status"
            />

        </div>

        {{-- Account navigation --}}
        <div class="space-y-1 p-2">

            @if (\Illuminate\Support\Facades\Route::has('profile.show'))

                <a
                    href="{{ route('profile.show') }}"
                    class="flex items-center gap-3
                           rounded-lg px-3 py-2.5
                           text-sm text-slate-700
                           transition-colors
                           hover:bg-slate-100
                           focus-visible:outline-2
                           focus-visible:outline-brand-blue"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                    </svg>

                    <span>Profil saya</span>

                </a>

            @else

                <div
                    aria-disabled="true"
                    class="flex items-center gap-3
                           rounded-lg px-3 py-2.5
                           text-sm text-slate-500"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="7" r="4"/>
                        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                    </svg>

                    <span class="flex-1">
                        Profil saya
                    </span>

                    <span class="rounded bg-slate-100
                                 px-1.5 py-1 text-xs">
                        Segera
                    </span>

                </div>

            @endif

        </div>

        {{-- Secure logout --}}
        <div class="border-t border-app-border p-2">

            <form
                id="profile-logout-form"
                method="POST"
                action="{{ route('logout') }}"
            >
                @csrf

                <button
                    type="submit"
                    class="flex w-full items-center
                           gap-3 rounded-lg px-3 py-2.5
                           text-left text-sm font-medium
                           text-red-700 transition-colors
                           hover:bg-red-50
                           focus-visible:outline-2
                           focus-visible:outline-red-600"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M10 4H5v16h5"/>
                        <path d="M10 12h11"/>
                        <path d="m17 8 4 4-4 4"/>
                    </svg>

                    <span>Keluar dari akun</span>

                </button>

            </form>

        </div>

    </div>

</details>
