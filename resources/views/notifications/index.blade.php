@extends('layouts.app')

@section('title', 'Notifikasi')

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
        Notifikasi
    </span>

@endsection

@section('content')

    {{-- Page heading --}}
    <div class="mb-8 flex flex-wrap
                items-start justify-between gap-4">

        <div class="min-w-0 space-y-2">

            <h1 class="text-2xl font-bold tracking-tight
                       text-app-text sm:text-3xl">
                Notifikasi
            </h1>

            <p class="text-sm text-app-muted">
                Pantau informasi dan aktivitas terkait akun kamu.
            </p>

        </div>

        @if ($unreadCount > 0)

            <form
                method="POST"
                action="{{ route('notifications.read-all') }}"
            >
                @csrf
                @method('PATCH')

                <button
                    type="submit"
                    class="inline-flex items-center
                           justify-center gap-2
                           rounded-lg border border-app-border
                           bg-white px-4 py-2.5
                           text-sm font-medium text-app-text
                           transition-colors hover:bg-slate-50
                           focus-visible:outline-2
                           focus-visible:outline-offset-2
                           focus-visible:outline-brand-blue"
                >
                    <svg
                        viewBox="0 0 24 24"
                        class="size-5"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="m2 12 4 4 9-9"/>
                        <path d="m11 15 2 2 9-9"/>
                    </svg>

                    Tandai semua sudah dibaca

                </button>

            </form>

        @endif

    </div>

    {{-- Unread information --}}
    <div class="mb-6 flex items-center gap-4
                rounded-xl border border-app-border
                bg-app-surface p-5 shadow-sm">

        <div
            class="flex size-12 shrink-0 items-center
                   justify-center rounded-xl
                   bg-blue-50 text-brand-blue"
            aria-hidden="true"
        >
            <svg
                viewBox="0 0 24 24"
                class="size-6"
                fill="none"
                stroke="currentColor"
                stroke-width="1.7"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                <path d="M10 21h4"/>
            </svg>
        </div>

        <div>

            <p class="text-sm text-app-muted">
                Notifikasi belum dibaca
            </p>

            <p
                id="notification-page-unread-count"
                class="mt-1 text-2xl font-bold
                       tabular-nums text-app-text"
            >
                {{ number_format($unreadCount, 0, ',', '.') }}
            </p>

        </div>

    </div>

    {{-- Notification list --}}
    <section
        id="notification-center"
        class="min-w-0 overflow-hidden rounded-xl
               border border-app-border
               bg-app-surface shadow-sm"
    >

        {{-- Filters --}}
        <div class="border-b border-app-border p-4">

            @php
                $filters = [
                    'all' => 'Semua',
                    'unread' => 'Belum dibaca',
                    'read' => 'Sudah dibaca',
                ];
            @endphp

            <nav
                class="flex flex-wrap items-center gap-2"
                aria-label="Filter notifikasi"
            >

                @foreach ($filters as $key => $label)

                    <a
                        href="{{ route('notifications.index', ['filter' => $key]) }}"

                        @if ($filter === $key)
                            aria-current="page"
                        @endif

                        @class([
                            'rounded-lg px-3 py-2 text-sm font-medium',
                            'transition-colors',
                            'focus-visible:outline-2',
                            'focus-visible:outline-offset-2',
                            'focus-visible:outline-brand-blue',
                            'bg-brand-blue text-white'
                                => $filter === $key,
                            'text-slate-600 hover:bg-slate-100'
                                => $filter !== $key,
                        ])
                    >
                        {{ $label }}

                        @if ($key === 'unread' && $unreadCount > 0)

                            <span class="ml-1 text-xs">
                                ({{ $unreadCount }})
                            </span>

                        @endif

                    </a>

                @endforeach

            </nav>

        </div>

        {{-- Notification records --}}
        <div class="divide-y divide-app-border">

            @forelse ($notifications as $notification)

                <x-notifications.item
                    :notification="$notification"
                    class="sm:px-6 sm:py-5"
                />

            @empty

                <x-ui.empty-state
                    :title="match ($filter) {
                        'unread' => 'Tidak ada notifikasi belum dibaca',
                        'read' => 'Belum ada notifikasi yang dibaca',
                        default => 'Belum ada notifikasi',
                    }"
                    description="Notifikasi yang sesuai akan ditampilkan di sini."
                />

            @endforelse

        </div>

        {{-- Pagination --}}
        @if ($notifications->hasPages())

            <div class="border-t border-app-border
                        px-4 py-4 sm:px-6">

                {{ $notifications->links() }}

            </div>

        @endif

    </section>

@endsection
