@extends('layouts.app')
@section('title', 'Laporan Inventaris')
@section('content')
<div class="space-y-6">
    <x-ui.page-heading title="Laporan Inventaris" description="Laporan stok, peminjaman, pengembalian dan mutasi." />
    <x-ui.card title="Filter laporan">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="grid gap-4 sm:grid-cols-3">
            <x-ui.select name="type" label="Jenis laporan" :value="$type" :options="['stocks'=>'Stok saat ini','loans'=>'Peminjaman','returns'=>'Pengembalian','movements'=>'Mutasi stok']" />
            <x-ui.input name="from" label="Dari tanggal" type="date" :value="$filters['from'] ?? ''" />
            <x-ui.input name="to" label="Sampai tanggal" type="date" :value="$filters['to'] ?? ''" />
            <div class="flex flex-wrap gap-2 sm:col-span-3">
                <x-ui.button type="submit">Tampilkan</x-ui.button>
                <x-ui.button variant="secondary" :href="route('admin.reports.export', array_merge($filters,['type'=>$type]))">Unduh CSV</x-ui.button>
                <x-ui.button variant="ghost" :href="route('admin.reports.index')">Reset</x-ui.button>
            </div>
        </form>
        <p class="mt-3 text-sm text-app-muted">Filter tanggal berlaku pada transaksi dan mutasi, bukan saldo stok saat ini. Semua status termasuk nonaktif ditampilkan.</p>
    </x-ui.card>
    <x-ui.card title="Hasil laporan" :description="'Jumlah record: '.$rows->total()">
        <x-ui.table caption="Hasil laporan" min-width="lg">
            <x-slot:head>
                <tr class="bg-slate-50 text-left">
                    @foreach ($headers as $header)
                        <th scope="col" class="p-3">{{ $header }}</th>
                    @endforeach
                </tr>
            </x-slot:head>
            @foreach ($rows as $row)
                <tr class="border-b border-app-border">
                    @foreach ((array) $row as $value)
                        <td class="p-3">{{ $value }}</td>
                    @endforeach
                </tr>
            @endforeach
        </x-ui.table>
        @if ($rows->isEmpty())
            <x-ui.empty-state title="Tidak ada data" />
        @endif
        <div class="mt-4">{{ $rows->links() }}</div>
    </x-ui.card>
</div>
@endsection
