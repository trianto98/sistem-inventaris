@props([
    'notification',
    'compact' => false,
])

@php
    $data = $notification->data;

    $event = $data['event'] ?? $notification->type;

    $title = $data['title'] ?? 'Notifikasi sistem';

    $message = $data['message'] ?? 'Informasi baru dari sistem.';

    $isUnread = is_null($notification->read_at);

    $tone = match ($event) {
        'account.approved',
        'loan.approved',
        'return.approved'
            => 'bg-green-100 text-green-700',

        'account.rejected',
        'loan.rejected',
        'return.rejected',
        'loan.overdue'
            => 'bg-red-100 text-red-700',

        'loan.due_soon',
        'stock.low'
            => 'bg-amber-100 text-amber-700',

        default
            => 'bg-blue-100 text-blue-700',
    };
@endphp

<article
    data-notification-id="{{ $notification->id }}"
    {{ $attributes->class([
        'flex min-w-0 items-start gap-3 p-4',
        'bg-blue-50/70' => $isUnread,
        'bg-app-surface' => ! $isUnread,
    ]) }}
>

    {{-- Notification icon --}}
    <div
        class="flex size-10 shrink-0 items-center
               justify-center rounded-lg {{ $tone }}"
        aria-hidden="true"
    >

        <svg
            viewBox="0 0 24 24"
            class="size-5"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
        >

            @switch($event)

                @case('account.approved')
                @case('loan.approved')
                @case('return.approved')

                    <circle cx="12" cy="12" r="9"/>
                    <path d="m8 12 3 3 5-6"/>

                    @break

                @case('account.rejected')
                @case('loan.rejected')
                @case('return.rejected')

                    <circle cx="12" cy="12" r="9"/>
                    <path d="m9 9 6 6m0-6-6 6"/>

                    @break

                @case('account.registered')

                    <circle cx="9" cy="7" r="4"/>
                    <path d="M2 21v-2a7 7 0 0 1 14 0v2"/>
                    <path d="M19 8v6m-3-3h6"/>

                    @break

                @case('loan.due_soon')
                @case('loan.overdue')

                    <circle cx="12" cy="12" r="9"/>
                    <path d="M12 7v5l3 2"/>

                    @break

                @default

                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                    <path d="M10 21h4"/>

            @endswitch

        </svg>

    </div>

    {{-- Notification content --}}
    <div class="min-w-0 flex-1">

        <div class="flex items-start justify-between gap-2">

            <h3 class="wrap-break-word text-sm
                       font-semibold text-app-text">
                {{ $title }}
            </h3>

            @if ($isUnread)

                <span
                    class="mt-1.5 size-2 shrink-0
                           rounded-full bg-brand-blue"
                    aria-hidden="true"
                ></span>

                <span class="sr-only">
                    Belum dibaca
                </span>

            @endif

        </div>

        <p @class([
            'mt-1 wrap-break-word text-xs leading-relaxed text-app-muted',
            'line-clamp-3' => $compact,
        ])>
            {{ $message }}
        </p>

        <div class="mt-3 flex flex-wrap
                    items-center justify-between gap-2">

            <time
                datetime="{{ $notification->created_at->toIso8601String() }}"
                title="{{ $notification->created_at->translatedFormat('d F Y, H:i') }}"
                class="text-xs text-app-muted"
            >
                {{ $notification->created_at->diffForHumans() }}
            </time>

            @if ($isUnread)

                <form
                    method="POST"
                    action="{{ route('notifications.read', $notification->id) }}"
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
                        Tandai dibaca
                    </button>

                </form>

            @else

                <span class="text-xs text-app-muted">
                    Sudah dibaca
                </span>

            @endif

        </div>

    </div>

</article>
