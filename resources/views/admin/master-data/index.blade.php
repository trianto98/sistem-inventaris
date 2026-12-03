@extends('layouts.app')

@section('title', 'Master Data')

@section('breadcrumb')
    <a
        href="{{ route('dashboard') }}"
        class="hover:text-brand-blue hover:underline"
    >
        Beranda
    </a>

    <span class="mx-2" aria-hidden="true">/</span>

    <span aria-current="page">Master Data</span>
@endsection

@section('content')
    @php
        $modules = [
            [
                'title' => 'Kategori barang',
                'description' => 'Kelola pengelompokan barang inventaris.',
                'route' => 'admin.master-data.categories.index',
            ],
            [
                'title' => 'Gudang',
                'description' => 'Kelola lokasi penyimpanan inventaris.',
                'route' => 'admin.master-data.warehouses.index',
            ],
            [
                'title' => 'Barang',
                'description' => 'Kelola identitas dan informasi barang.',
                'route' => 'admin.master-data.items.index',
            ],
            [
                'title' => 'Stok',
                'description' => 'Kelola kuantitas barang pada setiap gudang.',
                'route' => 'admin.master-data.stocks.index',
            ],
            [
                'title' => 'Mutasi stok',
                'description' => 'Lihat riwayat perubahan kuantitas stok.',
                'route' => 'admin.master-data.stock-movements.index',
            ],
            [
                'title' => 'Katalog barang',
                'description' => 'Lihat katalog barang inventaris.',
                'route' => 'catalog.index',
            ],
        ];
    @endphp

    <div id="master-data-page" class="space-y-6">

        <x-ui.page-heading
            title="Master Data"
            description="Kelola data utama dan informasi inventaris."
        />

        {{-- Master data statistics --}}
        <section
            id="master-data-statistics"
            aria-label="Ringkasan master data"
            class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
        >

            <x-ui.stat-card
                id="master-stat-categories"
                label="Kategori"
                :value="$statistics['categories']"
                description="Seluruh kategori barang"
                tone="blue"
            />

            <x-ui.stat-card
                id="master-stat-warehouses"
                label="Gudang"
                :value="$statistics['warehouses']"
                description="Seluruh lokasi penyimpanan"
                tone="teal"
            />

            <x-ui.stat-card
                id="master-stat-items"
                label="Jenis barang"
                :value="$statistics['items']"
                description="Seluruh barang inventaris"
                tone="purple"
            />

            <x-ui.stat-card
                id="master-stat-stocks"
                label="Record stok"
                :value="$statistics['stocks']"
                description="Kombinasi barang dan gudang"
                tone="green"
            />

        </section>

        <x-ui.alert
            tone="info"
            title="Informasi master data"
        >
            Statistik pada halaman ini mencakup seluruh
            record master data, termasuk data nonaktif.
            Record stok merupakan kombinasi barang
            dan gudang, bukan total kuantitas barang.
        </x-ui.alert>

        {{-- Module navigation --}}
        <section
            id="master-data-modules"
            aria-labelledby="master-data-modules-title"
            class="space-y-4"
        >

            <h2
                id="master-data-modules-title"
                class="text-lg font-semibold text-app-text"
            >
                Modul pengelolaan
            </h2>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">

                @foreach ($modules as $module)

                    <x-ui.card
                        :title="$module['title']"
                        :description="$module['description']"
                    >

                        @if (\Illuminate\Support\Facades\Route::has($module['route']))

                            <x-ui.button
                                :href="route($module['route'])"
                                variant="secondary"
                            >
                                Buka modul
                            </x-ui.button>

                        @else

                            <x-ui.badge
                                tone="neutral"
                                label="Dalam pengembangan"
                            />

                        @endif

                    </x-ui.card>

                @endforeach

            </div>

        </section>

    </div>
@endsection
