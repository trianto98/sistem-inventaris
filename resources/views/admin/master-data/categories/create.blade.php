@extends('layouts.app')

@section('title', 'Tambah Kategori')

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

    <span aria-current="page">Tambah</span>
@endsection

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">

        <x-ui.page-heading
            title="Tambah kategori"
            description="Buat kategori baru untuk pengelompokan barang."
        />

        <x-ui.card
            title="Informasi kategori"
            description="Lengkapi informasi kategori di bawah ini."
        >

            <form
                method="POST"
                action="{{ route('admin.master-data.categories.store') }}"
            >
                @csrf

                @include(
                    'admin.master-data.categories._form',
                    [
                        'submitLabel' => 'Simpan kategori',
                    ]
                )

            </form>

        </x-ui.card>

    </div>
@endsection
