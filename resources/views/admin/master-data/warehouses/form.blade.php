@extends('layouts.app')
@section('title', 'Master Gudang')
@section('breadcrumb')
    <a href="{{ route('admin.master-data.index') }}">Master Data</a> / <a href="{{ route('admin.master-data.warehouses.index') }}">Gudang</a>
@endsection
@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <x-ui.page-heading :title="$record->exists ? 'Edit Gudang' : 'Tambah Gudang'" />
    <x-ui.card title="Informasi Gudang">
        <form method="POST" enctype="multipart/form-data" action="{{ $record->exists ? route('admin.master-data.warehouses.update',$record) : route('admin.master-data.warehouses.store') }}" class="space-y-5">
            @csrf
            @if ($record->exists)
                @method('PATCH')
            @endif
            <x-ui.input name="code" label="Kode" :value="$record->code" maxlength="30" :required="true" />
            <x-ui.input name="name" label="Nama" :value="$record->name" :required="true" />
            <x-ui.input name="location" label="Lokasi" :value="$record->location" maxlength="255" :required="true" />
            <x-ui.textarea name="description" label="Deskripsi" :value="$record->description" rows="5" maxlength="2000" />
            <x-ui.checkbox name="is_active" label="Aktif" :checked="(bool) $record->is_active" />
            <div class="flex justify-end gap-3"><x-ui.button variant="secondary" :href="route('admin.master-data.warehouses.index')">Batal</x-ui.button><x-ui.button type="submit">Simpan</x-ui.button></div>
        </form>
    </x-ui.card>
</div>
@endsection
