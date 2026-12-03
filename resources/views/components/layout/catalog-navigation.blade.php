@if(auth()->user()?->isActive())
<x-layout.sidebar-link :href="route('catalog.index')" :active="request()->routeIs('catalog.*')">
<svg viewBox="0 0 24 24" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5h16v14H4zM4 10h16M10 10v9"/></svg><span>Katalog Barang</span>
</x-layout.sidebar-link>
@endif
