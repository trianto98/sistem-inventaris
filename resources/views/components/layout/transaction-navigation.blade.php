@if (auth()->user()?->isUser())
<x-layout.sidebar-link :href="route('loans.index')" :active="request()->routeIs('loans.*')">Peminjaman &amp; Pengembalian</x-layout.sidebar-link>
@elseif (auth()->user()?->isAdmin() || auth()->user()?->isSuperadmin())
<x-layout.sidebar-link :href="route('admin.transactions.index')" :active="request()->routeIs('admin.transactions.*','admin.loans.*')">Persetujuan Transaksi</x-layout.sidebar-link>
@endif
