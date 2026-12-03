@extends('layouts.app')

@section('title', 'Detail Kategori')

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

    <span aria-current="page">Detail</span>
@endsection

@section('content')
    <div id="category-detail-page" class="space-y-6">

        <x-ui.page-heading
            :title="$category->name"
            :description="'Detail kategori '.$category->code"
        >
            <x-slot:actions>

                <x-ui.button
                    variant="secondary"
                    :href="route('admin.master-data.categories.index')"
                >
                    Kembali
                </x-ui.button>

                <x-ui.button
                    :href="route('admin.master-data.categories.edit', $category)"
                >
                    Edit kategori
                </x-ui.button>

            </x-slot:actions>
        </x-ui.page-heading>

        <x-ui.card title="Informasi kategori">

            <dl class="grid gap-5 sm:grid-cols-2">

                <div>
                    <dt class="text-sm text-app-muted">
                        Kode kategori
                    </dt>

                    <dd class="mt-1 font-medium">
                        {{ $category->code }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-app-muted">
                        Status
                    </dt>

                    <dd class="mt-1">

                        <x-ui.badge
                            :tone="$category->is_active ? 'success' : 'neutral'"
                            :label="$category->is_active ? 'Aktif' : 'Nonaktif'"
                        />

                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-app-muted">
                        Nama kategori
                    </dt>

                    <dd class="mt-1 font-medium">
                        {{ $category->name }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-app-muted">
                        Jumlah jenis barang
                    </dt>

                    <dd class="mt-1 font-medium">
                        {{ $category->items_count }}
                    </dd>
                </div>

                <div class="sm:col-span-2">
                    <dt class="text-sm text-app-muted">
                        Deskripsi
                    </dt>

                    <dd class="mt-1 whitespace-pre-wrap wrap-break-word">{{ $category->description ?: 'Tidak ada deskripsi.' }}</dd>
                </div>

                <div>
                    <dt class="text-sm text-app-muted">
                        Dibuat
                    </dt>

                    <dd class="mt-1 text-sm">
                        {{ $category->created_at?->translatedFormat('d F Y, H:i') }}
                    </dd>
                </div>

                <div>
                    <dt class="text-sm text-app-muted">
                        Terakhir diperbarui
                    </dt>

                    <dd class="mt-1 text-sm">
                        {{ $category->updated_at?->translatedFormat('d F Y, H:i') }}
                    </dd>
                </div>

            </dl>

        </x-ui.card>

        {{-- Related items --}}
        <x-ui.card
            title="Barang dalam kategori"
            :description="'Jumlah jenis barang: '.$category->items_count"
        >

            @if ($items->isEmpty())

                <x-ui.empty-state
                    title="Belum ada barang"
                    description="Belum ada barang yang menggunakan kategori ini."
                />

            @else

                <x-ui.table
                    caption="Barang terkait kategori"
                    min-width="md"
                >
                    <x-slot:head>
                        <tr class="bg-slate-50 text-left">

                            <th scope="col" class="px-4 py-3">
                                Kode
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Nama barang
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Satuan
                            </th>

                            <th scope="col" class="px-4 py-3">
                                Status barang
                            </th>

                        </tr>
                    </x-slot:head>

                    @foreach ($items as $item)

                        <tr class="border-b border-app-border last:border-0">

                            <td class="px-4 py-3">
                                {{ $item->code }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $item->name }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $item->unit }}
                            </td>

                            <td class="px-4 py-3">

                                <x-ui.badge
                                    :tone="$item->is_active ? 'success' : 'neutral'"
                                    :label="$item->is_active ? 'Aktif' : 'Nonaktif'"
                                />

                            </td>

                        </tr>

                    @endforeach

                </x-ui.table>

                <div class="mt-4">
                    {{ $items->links() }}
                </div>

            @endif

        </x-ui.card>

        {{-- Permanent deletion --}}
        <x-ui.card
            title="Penghapusan kategori"
            description="Penghapusan permanen tidak dapat dibatalkan."
        >

            @if ($category->is_active)

                <x-ui.alert tone="info">
                    Nonaktifkan kategori terlebih dahulu
                    sebelum melakukan penghapusan permanen.
                </x-ui.alert>

            @elseif ($category->items_count > 0)

                <x-ui.alert tone="warning">
                    Kategori masih digunakan oleh barang
                    dan tidak dapat dihapus.
                </x-ui.alert>

            @else

                <form
                    method="POST"
                    action="{{ route('admin.master-data.categories.destroy', $category) }}"
                >
                    @csrf
                    @method('DELETE')

                    <x-ui.button
                        type="submit"
                        variant="danger"
                        :data-confirm="'Hapus permanen kategori '.$category->name.'?'"
                    >
                        Hapus kategori
                    </x-ui.button>

                </form>

            @endif

        </x-ui.card>

    </div>
@endsection
