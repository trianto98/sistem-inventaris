@php
    $actor = auth()->user();
@endphp

@if ($actor && $actor->isActive()
    && ($actor->isAdmin() || $actor->isSuperadmin()))

    <x-layout.sidebar-link
        :href="route('admin.master-data.index')"
        :active="request()->routeIs('admin.master-data.*')"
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
            <ellipse cx="12" cy="5" rx="8" ry="3"/>
            <path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>
            <path d="M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/>
        </svg>

        <span>Master Data</span>

    </x-layout.sidebar-link>

@endif
