@extends('layouts.app')
@section('title', 'Detail Stok')
@section('breadcrumb')
<a href="{{ route('dashboard') }}">Beranda</a> / <span>Detail Stok</span>
@endsection
@section('content')
<div class="space-y-6">

<x-ui.page-heading :title="$stock->item->name" :description="$stock->warehouse->name.' · '.$stock->item->unit"><x-slot:actions><x-ui.button variant="secondary" :href="route('admin.master-data.stocks.index')">Kembali</x-ui.button></x-slot:actions></x-ui.page-heading>
<div class="grid gap-4 sm:grid-cols-3"><x-ui.stat-card label="Total" :value="$stock->quantity_total"/><x-ui.stat-card label="Tersedia" :value="$stock->quantity_available" tone="green"/><x-ui.stat-card label="Dialokasikan" :value="$stock->quantity_total-$stock->quantity_available" tone="amber"/></div>
<div class="grid gap-4 lg:grid-cols-2">
<x-ui.card title="Minimum stok"><form method="POST" action="{{ route('admin.master-data.stocks.update',$stock) }}" class="space-y-4">@csrf @method('PATCH')
<x-ui.input name="minimum_stock" label="Minimum stok" type="number" min="0" max="2147483647" :value="$stock->minimum_stock" :required="true"/><x-ui.button type="submit">Simpan minimum</x-ui.button></form></x-ui.card>
<x-ui.card title="Mutasi stok">
@if($stock->item->is_active && $stock->item->category->is_active && $stock->warehouse->is_active)
<form method="POST" action="{{ route('admin.master-data.stocks.mutate',$stock) }}" class="space-y-4">@csrf
<x-ui.select name="type" label="Jenis mutasi" :options="['stock_in'=>'Stock In','stock_out'=>'Stock Out','adjustment'=>'Adjustment (total akhir)']" :required="true" />
<x-ui.input name="quantity" label="Kuantitas" type="number" min="0" max="2147483647" :required="true" help="In/Out: jumlah perubahan. Adjustment: total akhir termasuk barang dipinjam." />
<x-ui.textarea name="notes" label="Alasan mutasi" maxlength="1000" :required="true" />
<x-ui.button type="submit" data-confirm="Simpan mutasi stok?">Simpan mutasi</x-ui.button>
</form>
@else<x-ui.alert tone="warning">Aktifkan barang, kategori dan gudang sebelum mutasi.</x-ui.alert>@endif
</x-ui.card></div>
<x-ui.card title="Riwayat mutasi">@include('admin.master-data.stocks._movements')<div class="mt-4">{{ $movements->links() }}</div></x-ui.card>

</div>
@endsection
