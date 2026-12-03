@extends('layouts.app')
@section('title', 'Master Barang')
@section('breadcrumb')
    <a href="{{ route('admin.master-data.index') }}">Master Data</a> / <a href="{{ route('admin.master-data.items.index') }}">Barang</a>
@endsection
@section('content')
<div class="space-y-6">
    <x-ui.page-heading :title="$record->name" :description="$record->code">
        <x-slot:actions><x-ui.button variant="secondary" :href="route('admin.master-data.items.index')">Kembali</x-ui.button><x-ui.button :href="route('admin.master-data.items.edit',$record)">Edit</x-ui.button></x-slot:actions>
    </x-ui.page-heading>
    <x-ui.card title="Informasi Barang">
        @if ($record->image)
            <img src="{{ route('admin.master-data.items.photo',$record) }}" alt="Foto {{ $record->name }}" class="mb-4 h-48 w-48 rounded-lg object-contain" />
        @endif
        <div class="space-y-3"><p>{{ $record->category->name }} · {{ $record->brand ?: '-' }} · {{ $record->unit }}</p><x-ui.badge :tone="$record->is_active ? 'success' : 'neutral'" :label="$record->is_active ? 'Aktif' : 'Nonaktif'" /><p class="whitespace-pre-wrap">{{ $record->description ?: '-' }}</p></div>
    </x-ui.card>
    <x-ui.card title="Stok terkait">
        @if ($stocks->isEmpty())
            <x-ui.empty-state title="Belum ada stok" />
        @else
            <x-ui.table caption="Stok terkait" min-width="md">
                <x-slot:head><tr class="bg-slate-50 text-left"><th class="p-3">Lokasi / barang</th><th class="p-3">Total</th><th class="p-3">Tersedia</th></tr></x-slot:head>
                @foreach ($stocks as $stock)
                    <tr class="border-b"><td class="p-3">{{ $stock->warehouse->name }}</td><td class="p-3">{{ $stock->quantity_total }}</td><td class="p-3">{{ $stock->quantity_available }}</td></tr>
                @endforeach
            </x-ui.table>
            {{ $stocks->links() }}
        @endif
    </x-ui.card>
    <x-ui.card title="Penghapusan">
        @if ($record->is_active || $record->stocks_count > 0)
            <x-ui.alert tone="warning">Data harus nonaktif dan tidak memiliki record stok sebelum dapat dihapus.</x-ui.alert>
        @else
            <form method="POST" action="{{ route('admin.master-data.items.destroy',$record) }}">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger" data-confirm="Hapus data secara permanen?">Hapus Barang</x-ui.button>
            </form>
        @endif
    </x-ui.card>
</div>
@endsection
