@extends('layouts.app')
@section('title', 'Mutasi Stok')
@section('breadcrumb')
<a href="{{ route('dashboard') }}">Beranda</a> / <span>Mutasi Stok</span>
@endsection
@section('content')
<div class="space-y-6">

<x-ui.page-heading title="Riwayat mutasi stok" description="Audit saldo sebelum dan sesudah perubahan." />
<x-ui.card title="Riwayat"><form method="GET" class="mb-4 flex flex-wrap items-end gap-3"><x-ui.select name="type" label="Jenis" :options="[''=>'Semua','opening'=>'Saldo awal','stock_in'=>'Stock In','stock_out'=>'Stock Out','adjustment'=>'Adjustment','loan'=>'Peminjaman','return'=>'Pengembalian']" :value="$type"/><x-ui.input name="stock_id" label="ID stok (opsional)" type="number" min="1" :value="$stockId"/><x-ui.button type="submit">Filter</x-ui.button><x-ui.button variant="secondary" :href="route('admin.master-data.stock-movements.index')">Reset</x-ui.button></form>
@include('admin.master-data.stocks._movements')<div class="mt-4">{{ $movements->links() }}</div></x-ui.card>

</div>
@endsection
