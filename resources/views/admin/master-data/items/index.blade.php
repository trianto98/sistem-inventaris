@extends('layouts.app')
@section('title', 'Master Barang')
@section('breadcrumb')
    <a href="{{ route('admin.master-data.index') }}">Master Data</a> / <a href="{{ route('admin.master-data.items.index') }}">Barang</a>
@endsection
@section('content')
<div class="space-y-6">
    <x-ui.page-heading title="Master Barang" description="Kelola data inventaris.">
        <x-slot:actions><x-ui.button :href="route('admin.master-data.items.create')">+ Tambah Barang</x-ui.button></x-slot:actions>
    </x-ui.page-heading>
    <x-ui.card title="Daftar Barang">
        <form method="GET" action="{{ route('admin.master-data.items.index') }}" class="mb-5 flex flex-wrap items-end gap-3">
            <div class="flex-1 basis-56"><x-ui.input name="search" label="Cari" :value="$search" maxlength="100" /></div>
            <x-ui.select name="status" label="Status" :options="['all'=>'Semua','active'=>'Aktif','inactive'=>'Nonaktif']" :value="$status" />
            <x-ui.button type="submit">Cari</x-ui.button>
            <x-ui.button variant="secondary" :href="route('admin.master-data.items.index')">Reset</x-ui.button>
        </form>
        @if ($records->isEmpty())
            <x-ui.empty-state title="Tidak ada data" />
        @else
            <x-ui.table caption="Daftar Barang" min-width="lg">
                <x-slot:head><tr class="bg-slate-50 text-left"><th class="p-3">Kode</th><th class="p-3">Nama</th><th class="p-3">Informasi</th><th class="p-3">Record stok</th><th class="p-3">Status</th><th class="p-3">Aksi</th></tr></x-slot:head>
                @foreach ($records as $record)
                    <tr class="border-b border-app-border"><td class="p-3">{{ $record->code }}</td><td class="p-3">{{ $record->name }}</td><td class="p-3">{{ $record->category->name }} · {{ $record->brand ?: '-' }} · {{ $record->unit }}</td><td class="p-3">{{ $record->stocks_count }}</td><td class="p-3"><x-ui.badge :tone="$record->is_active ? 'success' : 'neutral'" :label="$record->is_active ? 'Aktif' : 'Nonaktif'" /></td><td class="p-3"><div class="flex gap-2"><x-ui.button size="sm" variant="secondary" :href="route('admin.master-data.items.show',$record)">Detail</x-ui.button><x-ui.button size="sm" :href="route('admin.master-data.items.edit',$record)">Edit</x-ui.button></div></td></tr>
                @endforeach
            </x-ui.table>
            <div class="mt-4">{{ $records->links() }}</div>
        @endif
    </x-ui.card>
</div>
@endsection
