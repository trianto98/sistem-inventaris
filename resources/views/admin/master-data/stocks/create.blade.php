@extends('layouts.app')
@section('title', 'Tambah Stok')
@section('breadcrumb')
<a href="{{ route('dashboard') }}">Beranda</a> / <span>Tambah Stok</span>
@endsection
@section('content')
<div class="space-y-6">

<x-ui.page-heading title="Tambah stok" description="Buat saldo awal untuk satu kombinasi barang dan gudang." />
<x-ui.card title="Saldo awal"><form method="POST" action="{{ route('admin.master-data.stocks.store') }}" class="space-y-4">
@csrf
<x-ui.select name="item_id" label="Barang" :options="$items" placeholder="Pilih barang" :required="true" />
<x-ui.select name="warehouse_id" label="Gudang" :options="$warehouses" placeholder="Pilih gudang" :required="true" />
<x-ui.input name="quantity" label="Kuantitas awal" type="number" min="0" max="2147483647" step="1" value="0" :required="true" />
<x-ui.input name="minimum_stock" label="Minimum stok" type="number" min="0" max="2147483647" step="1" value="0" :required="true" />
<x-ui.textarea name="notes" label="Alasan / sumber saldo awal" maxlength="1000" :required="true" />
<x-ui.button type="submit">Simpan stok</x-ui.button><x-ui.button variant="secondary" :href="route('admin.master-data.stocks.index')">Batal</x-ui.button>
</form></x-ui.card>

</div>
@endsection
