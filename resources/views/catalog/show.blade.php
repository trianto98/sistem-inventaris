@extends('layouts.app')

@section('title', 'Detail Barang')

@section('breadcrumb')
    <a
        href="{{ route('dashboard') }}"
        class="hover:text-brand-blue"
    >
        Beranda
    </a>

    <span class="mx-2">/</span>

    <a
        href="{{ route('catalog.index') }}"
        class="hover:text-brand-blue"
    >
        Katalog Barang
    </a>

    <span class="mx-2">/</span>

    <span aria-current="page">Detail Barang</span>
@endsection

@section('content')

    <div class="space-y-6">

        <x-ui.page-heading
            :title="$item->name"
            :description="$item->code.' · '.$item->category->name"
        >
            <x-slot:actions>

                <x-ui.button
                    variant="secondary"
                    :href="route('catalog.index')"
                >
                    Kembali
                </x-ui.button>

            </x-slot:actions>
        </x-ui.page-heading>

        {{-- Informasi barang --}}
        <x-ui.card title="Informasi barang">

            @if ($item->image)

                <img
                    src="{{ route('catalog.photo', $item) }}"
                    alt="Foto {{ $item->name }}"
                    class="mb-4 h-56 w-full rounded-lg object-contain"
                />

            @endif

            <div class="space-y-3">

                <p>
                    Merek: {{ $item->brand ?? '-' }}
                </p>

                <p>
                    Satuan: {{ $item->unit }}
                </p>

                <p class="whitespace-pre-wrap wrap-break-word">{{ $item->description ?? '-' }}</p>

            </div>

        </x-ui.card>

        {{-- Ketersediaan stok --}}
        <x-ui.card title="Ketersediaan per gudang">

            @if ($stocks->isEmpty())

                <x-ui.empty-state
                    title="Belum tersedia"
                    description="Belum ada stok pada gudang aktif."
                />

            @else

                <x-ui.table
                    caption="Ketersediaan barang"
                    min-width="sm"
                >

                    <x-slot:head>

                        <tr class="bg-slate-50 text-left">

                            <th scope="col" class="p-3">
                                Gudang
                            </th>

                            <th scope="col" class="p-3">
                                Tersedia
                            </th>

                        </tr>

                    </x-slot:head>

                    @foreach ($stocks as $stock)

                        <tr class="border-b border-app-border">

                            <td class="p-3">
                                {{ $stock->warehouse->name }}
                            </td>

                            <td class="p-3">
                                {{ $stock->quantity_available }}
                                {{ $item->unit }}
                            </td>

                        </tr>

                    @endforeach

                </x-ui.table>

                <div class="mt-4">

                    {{ $stocks->links() }}

                </div>

            @endif

        </x-ui.card>

        <x-ui.alert tone="info">

            Pengajuan peminjaman akan tersedia pada
            tahap transaksi.

        </x-ui.alert>

    </div>

@endsection
