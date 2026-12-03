<details
    id="notification-dropdown"
    data-notification-dropdown
    class="group relative shrink-0"
>

    {{-- Notification toggle --}}
    <summary
        id="notification-toggle"
        aria-label="Notifikasi, {{ $unreadCount }} belum dibaca"
        aria-controls="notification-panel"
        class="relative flex size-10 cursor-pointer
               list-none items-center justify-center
               rounded-lg text-slate-600
               transition-colors
               hover:bg-slate-100
               hover:text-brand-blue
               focus-visible:outline-2
               focus-visible:outline-offset-2
               focus-visible:outline-brand-blue"
    >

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
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
            <path d="M10 21h4"/>
        </svg>

        @if ($unreadCount > 0)

            <span
                id="notification-unread-count"
                class="absolute -right-1 -top-1
                       flex h-5 min-w-5 items-center
                       justify-center rounded-full
                       bg-red-600 px-1 text-[10px]
                       font-bold text-white
                       ring-2 ring-white"
                aria-hidden="true"
            >
                {{ $unreadCount > 99
                    ? '99+'
                    : $unreadCount }}
            </span>

        @endif

    </summary>

    {{-- Notification dropdown panel --}}
    <div
        id="notification-panel"
        class="fixed inset-x-4 top-[4.5rem] z-30
               flex max-h-[calc(100dvh-6rem)]
               flex-col overflow-hidden rounded-xl
               border border-app-border
               bg-app-surface shadow-lg
               sm:absolute sm:inset-x-auto
               sm:right-0 sm:top-full sm:mt-2
               sm:w-96"
    >

        {{-- Dropdown header --}}
        <div class="shrink-0 border-b
                    border-app-border p-4">

            <div class="flex items-center
                        justify-between gap-3">

                <h2 class="text-base font-semibold text-app-text">
                    Notifikasi
                </h2>

                <span class="text-xs text-app-muted">
                    {{ $unreadCount }} belum dibaca
                </span>

            </div>

            @if ($unreadCount > 0)

                <form
                    method="POST"
                    action="{{ route('notifications.read-all') }}"
                    class="mt-3"
                >
                    @csrf
                    @method('PATCH')

                    <button
                        type="submit"
                        class="rounded text-xs font-medium
                               text-brand-blue hover:underline
                               focus-visible:outline-2
                               focus-visible:outline-offset-2
                               focus-visible:outline-brand-blue"
                    >
                        Tandai semua sudah dibaca
                    </button>

                </form>

            @endif

        </div>

        {{-- Recent notifications --}}
        <div class="min-h-0 flex-1
                    divide-y divide-app-border
                    overflow-y-auto overscroll-contain">

            @forelse ($recentNotifications as $notification)

                <x-notifications.item
                    :notification="$notification"
                    :compact="true"
                />

            @empty

                <x-ui.empty-state
                    title="Belum ada notifikasi"
                    description="Informasi terbaru akan ditampilkan di sini."
                />

            @endforelse

        </div>

        {{-- Dropdown footer --}}
        <div class="shrink-0 border-t
                    border-app-border p-3">

            <a
                href="{{ route('notifications.index') }}"
                class="block rounded-lg px-3 py-2
                       text-center text-sm font-semibold
                       text-brand-blue
                       hover:bg-blue-50
                       focus-visible:outline-2
                       focus-visible:outline-brand-blue"
            >
                Lihat semua notifikasi
            </a>

        </div>

    </div>

</details>
