@extends('layouts.app')
@section('title', 'Master Barang')
@section('breadcrumb')
    <a href="{{ route('admin.master-data.index') }}">Master Data</a> / <a href="{{ route('admin.master-data.items.index') }}">Barang</a>
@endsection
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-ui.page-heading :title="$record->exists ? 'Edit Barang' : 'Tambah Barang'" />
    <x-ui.card title="Informasi Barang">
        <form method="POST" enctype="multipart/form-data" action="{{ $record->exists ? route('admin.master-data.items.update',$record) : route('admin.master-data.items.store') }}" class="space-y-5">
            @csrf
            @if ($record->exists)
                @method('PATCH')
            @endif
            <x-ui.input name="code" label="Kode" :value="$record->code" maxlength="30" :required="true" />
            <x-ui.input name="name" label="Nama" :value="$record->name" :required="true" />
            <x-ui.select name="category_id" label="Kategori" :options="$categories" :value="$record->category_id" :required="true" placeholder="Pilih kategori" />
            <x-ui.input name="brand" label="Merek" :value="$record->brand" maxlength="100" />
            <x-ui.input name="unit" label="Satuan" :value="$record->unit" maxlength="30" :required="true" />
            @if ($record->image)
                <img src="{{ route('admin.master-data.items.photo', $record) }}" alt="Foto barang" class="h-32 w-32 rounded-lg object-contain" />
                <x-ui.checkbox name="remove_photo" label="Hapus foto lama" :checked="false" />
            @endif
            <x-ui.input type="file" name="photo" label="Foto barang" accept="image/jpeg,image/png,image/webp" help="JPG, PNG atau WebP, maksimal 2 MB. Foto baru menggantikan foto lama." />
            <x-ui.textarea name="description" label="Deskripsi" :value="$record->description" rows="5" maxlength="2000" />
            <x-ui.checkbox name="is_active" label="Aktif" :checked="(bool) $record->is_active" />
            <div class="flex justify-end gap-3"><x-ui.button variant="secondary" :href="route('admin.master-data.items.index')">Batal</x-ui.button><x-ui.button type="submit">Simpan</x-ui.button></div>
        </form>
    </x-ui.card>
</div>
@endsection
