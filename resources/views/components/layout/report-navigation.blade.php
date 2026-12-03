@php($actor = auth()->user())
@if ($actor && $actor->isActive())
    @if ($actor->isAdmin() || $actor->isSuperadmin())
        <x-layout.sidebar-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')">Laporan</x-layout.sidebar-link>
    @endif
    @if ($actor->isSuperadmin())
        <x-layout.sidebar-link :href="route('admin.system.index')" :active="request()->routeIs('admin.system.index')">Administrator</x-layout.sidebar-link>
        <x-layout.sidebar-link :href="route('admin.system.logs')" :active="request()->routeIs('admin.system.logs')">Activity Log</x-layout.sidebar-link>
    @endif
@endif
