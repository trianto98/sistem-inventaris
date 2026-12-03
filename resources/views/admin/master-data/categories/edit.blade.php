@extends('layouts.app')

@section('title', 'Edit Kategori')

@section('breadcrumb')
    <a href="{{ route('admin.master-data.index') }}"
       class="hover:text-brand-blue">
        Master Data
    </a>

    <span class="mx-2">/</span>

    <a href="{{ route('admin.master-data.categories.index') }}"
       class="hover:text-brand-blue">
        Kategori
    </a>

    <span class="mx-2">/</span>

    <span aria-current="page">Edit</span>
@endsection

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">

        <x-ui.page-heading
            title="Edit kategori"
            :description="'Perbarui kategori '.$category->name.'.'"
        />

        <x-ui.alert
            tone="info"
            title="Informasi perubahan"
        >
            Menonaktifkan kategori akan membuat barang
            di dalamnya tidak tersedia untuk pengajuan
            peminjaman baru. Kategori dengan peminjaman
            yang belum selesai tidak dapat dinonaktifkan.
        </x-ui.alert>

        <x-ui.card title="Informasi kategori">

            <form
                method="POST"
                action="{{ route('admin.master-data.categories.update', $category) }}"
            >
                @csrf
                @method('PATCH')

                @include(
                    'admin.master-data.categories._form',
                    [
                        'submitLabel' => 'Simpan perubahan',
                    ]
                )

            </form>

        </x-ui.card>

    </div>
@endsection
