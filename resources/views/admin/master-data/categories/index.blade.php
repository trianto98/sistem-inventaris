@extends('layouts.app')

@section('title', 'Master Kategori')

@section('breadcrumb')
    <a href="{{ route('dashboard') }}"
       class="hover:text-brand-blue">
        Beranda
    </a>

    <span class="mx-2">/</span>

    <a href="{{ route('admin.master-data.index') }}"
       class="hover:text-brand-blue">
        Master Data
    </a>

    <span class="mx-2">/</span>

    <span aria-current="page">Kategori</span>
@endsection

@section('content')
    <div id="category-page" class="space-y-6">

        <x-ui.page-heading
            title="Master Kategori"
            description="Kelola pengelompokan barang inventaris."
        >
            <x-slot:actions>
                <x-ui.button
                    :href="route('admin.master-data.categories.create')"
                >
                    + Tambah kategori
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-heading>

        {{-- Statistics --}}
        <div class="grid gap-4 sm:grid-cols-3">

            <x-ui.stat-card
                label="Total kategori"
                :value="$statistics['total']"
                tone="blue"
            />

            <x-ui.stat-card
                label="Kategori aktif"
                :value="$statistics['active']"
                tone="green"
            />

            <x-ui.stat-card
                label="Kategori nonaktif"
                :value="$statistics['inactive']"
                tone="slate"
            />

        </div>

        <x-ui.card title="Daftar kategori">

            {{-- Search and filter --}}
            <form
                method="GET"
                action="{{ route('admin.master-data.categories.index') }}"
                class="mb-6 flex flex-wrap items-end gap-3"
            >
                <div class="min-w-0 flex-1 basis-56">

                    <x-ui.input
                        name="search"
                        label="Cari kategori"
                        type="search"
                        :value="$search"
                        placeholder="Kode atau nama kategori..."
                        maxlength="100"
                    />

                </div>

                <div class="w-full sm:w-44">

                    <x-ui.select
                        name="status"
                        label="Status"
                        :options="[
                            'all' => 'Semua status',
                            'active' => 'Aktif',
                            'inactive' => 'Nonaktif',
                        ]"
                        :value="$status"
                    />

                </div>

                <x-ui.button type="submit">
                    Cari
                </x-ui.button>

                <x-ui.button
                    variant="secondary"
                    :href="route('admin.master-data.categories.index')"
                >
                    Reset
                </x-ui.button>

            </form>

            {{-- Category table --}}
            @if ($categories->isEmpty())

                <x-ui.empty-state
                    title="Tidak ada kategori"
                    description="Tidak ditemukan kategori yang sesuai dengan pencarian."
                />

            @else

                <x-ui.table
                    caption="Daftar kategori barang"
                    min-width="lg"
                >
                    <x-slot:head>
                        <tr class="bg-slate-50 text-left">

                            <th scope="col" class="px-4 py-3">
                                Kode
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Nama kategori
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Jumlah barang
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Status
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Aksi
                            </th>

                        </tr>
                    </x-slot:head>

                    @foreach ($categories as $category)

                        <tr class="border-b border-app-border last:border-0">

                            <td class="px-4 py-4 font-medium">
                                {{ $category->code }}
                            </td>

                            <td class="px-4 py-4">

                                <p class="font-medium text-app-text">
                                    {{ $category->name }}
                                </p>

                                <p class="mt-1 max-w-xs truncate text-xs text-app-muted">
                                    {{ $category->description ?: '-' }}
                                </p>

                            </td>

                            <td class="px-4 py-4">
                                {{ number_format($category->items_count, 0, ',', '.') }}
                            </td>

                            <td class="px-4 py-4">

                                <x-ui.badge
                                    :tone="$category->is_active ? 'success' : 'neutral'"
                                    :label="$category->is_active ? 'Aktif' : 'Nonaktif'"
                                />

                            </td>

                            <td class="px-4 py-4">

                                <div class="flex flex-wrap gap-2">

                                    <x-ui.button
                                        size="sm"
                                        variant="secondary"
                                        :href="route('admin.master-data.categories.show', $category)"
                                    >
                                        Detail
                                    </x-ui.button>

                                    <x-ui.button
                                        size="sm"
                                        variant="primary"
                                        :href="route('admin.master-data.categories.edit', $category)"
                                    >
                                        Edit
                                    </x-ui.button>

                                </div>

                            </td>

                        </tr>

                    @endforeach

                </x-ui.table>

                <div class="mt-5">
                    {{ $categories->links() }}
                </div>

            @endif

        </x-ui.card>

    </div>
@endsection
