@props([
    'status',
])

<div @class([
    'mx-auto flex size-20 items-center justify-center rounded-full',
    'bg-amber-100 text-amber-600' => $status === 'pending',
    'bg-red-100 text-red-600' => $status === 'rejected',
    'bg-slate-200 text-slate-600' => ! in_array(
        $status,
        ['pending', 'rejected'],
        true
    ),
])>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 24 24"
        class="size-10"
        fill="none"
        stroke="currentColor"
        stroke-width="1.7"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
    >
        @switch($status)
            @case('pending')
                <circle cx="12" cy="12" r="9"/>
                <path d="M12 7v5l3 2"/>
                @break

            @case('rejected')
                <circle cx="12" cy="12" r="9"/>
                <path d="m9 9 6 6m0-6-6 6"/>
                @break

            @default
                <circle cx="9" cy="7" r="4"/>
                <path d="M2 21v-2a7 7 0 0 1 12-5"/>
                <path d="m16 15 5 5m0-5-5 5"/>
        @endswitch
    </svg>
</div>
