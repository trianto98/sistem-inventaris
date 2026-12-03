@extends('layouts.app')
@section('title', 'Katalog Barang')
@section('breadcrumb')
<a href="{{ route('dashboard') }}">Beranda</a> / <span>Katalog Barang</span>
@endsection
@section('content')
<div class="space-y-6">

<x-ui.page-heading title="Katalog barang" description="Informasi ketersediaan inventaris pada gudang aktif." />
<x-ui.card><form method="GET" class="flex flex-wrap items-end gap-3"><div class="flex-1 min-w-48"><x-ui.input name="search" label="Cari barang" :value="$search" /></div><x-ui.select name="category_id" label="Kategori" :options="[''=>'Semua kategori']+$categories" :value="$categoryId"/><x-ui.button type="submit">Cari</x-ui.button><x-ui.button variant="secondary" :href="route('catalog.index')">Reset</x-ui.button></form></x-ui.card>
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
@forelse($items as $item)
<x-ui.card>
@if($item->image)<img src="{{ route('catalog.photo',$item) }}" alt="Foto {{ $item->name }}" class="mb-4 h-40 w-full rounded-lg object-contain bg-slate-50" loading="lazy"/>@else<div class="mb-4 flex h-40 items-center justify-center rounded-lg bg-slate-50 text-app-muted">Belum ada foto</div>@endif
<p class="text-xs text-app-muted">{{ $item->code }} · {{ $item->category->name }}</p><h2 class="font-semibold">{{ $item->name }}</h2><p class="my-3">Tersedia: {{ (int)$item->available_quantity }} {{ $item->unit }}</p><x-ui.button :href="route('catalog.show',$item)" variant="secondary">Detail barang</x-ui.button>
</x-ui.card>
@empty<x-ui.empty-state title="Tidak ada barang"/>@endforelse
</div>{{ $items->links() }}

</div>
@endsection
