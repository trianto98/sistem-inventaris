@extends('layouts.app')
@section('title', 'Master Stok')
@section('breadcrumb')
<a href="{{ route('dashboard') }}">Beranda</a> / <span>Master Stok</span>
@endsection
@section('content')
<div class="space-y-6">

<x-ui.page-heading title="Master Stok" description="Saldo per barang dan gudang."><x-slot:actions><x-ui.button :href="route('admin.master-data.stocks.create')">Tambah stok</x-ui.button></x-slot:actions></x-ui.page-heading>
<x-ui.card title="Daftar stok">
<form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
<div class="flex-1 min-w-48"><x-ui.input name="search" label="Cari barang" :value="$search" /></div>
<x-ui.select name="warehouse_id" label="Gudang" :options="[''=>'Semua gudang']+$warehouses" :value="$warehouseId" />
<x-ui.select name="status" label="Status" :options="['all'=>'Semua','low'=>'Rendah','empty'=>'Habis','available'=>'Tersedia']" :value="$status" />
<x-ui.button type="submit">Cari</x-ui.button><x-ui.button variant="secondary" :href="route('admin.master-data.stocks.index')">Reset</x-ui.button>
</form>
<x-ui.table caption="Saldo stok" min-width="lg"><x-slot:head><tr class="bg-slate-50 text-left"><th class="p-3">Barang / gudang</th><th class="p-3">Total</th><th class="p-3">Tersedia</th><th class="p-3">Dialokasikan</th><th class="p-3">Minimum</th><th class="p-3">Aksi</th></tr></x-slot:head>
@forelse($stocks as $stock)
<tr class="border-b"><td class="p-3">{{ $stock->item->code }} — {{ $stock->item->name }}<p class="text-sm text-app-muted">{{ $stock->warehouse->name }} · {{ $stock->item->unit }}</p>@unless($stock->item->is_active && $stock->item->category->is_active && $stock->warehouse->is_active)<x-ui.badge tone="neutral" label="Nonoperasional" />@endunless</td><td class="p-3">{{ $stock->quantity_total }}</td><td class="p-3">{{ $stock->quantity_available }}</td><td class="p-3">{{ $stock->quantity_total-$stock->quantity_available }}</td><td class="p-3">{{ $stock->minimum_stock }}</td><td class="p-3"><x-ui.button size="sm" :href="route('admin.master-data.stocks.show',$stock)">Detail / mutasi</x-ui.button></td></tr>
@empty<tr><td colspan="6" class="p-4">Tidak ada stok.</td></tr>@endforelse
</x-ui.table><div class="mt-4">{{ $stocks->links() }}</div>
</x-ui.card>

</div>
@endsection
