@extends('layouts.app')
@section('title', 'Ajukan Peminjaman')
@section('content')
<div class="space-y-6">
<x-ui.page-heading title="Ajukan Peminjaman" description="Pilih barang dan kuantitas. Stok berkurang hanya setelah disetujui." />
<x-ui.card title="Form peminjaman">
<form method="POST" action="{{ route('loans.store') }}" class="space-y-4" id="loan-create-form">
@csrf
<x-ui.input name="due_date" label="Tanggal jatuh tempo" type="date" :value="today()->addDays(3)->format('Y-m-d')" :required="true" />
<x-ui.textarea name="purpose" label="Keperluan" :required="true" maxlength="2000" />
<x-ui.textarea name="notes" label="Catatan" maxlength="2000" />
<p class="text-sm text-app-muted">Centang barang yang ingin dipinjam. Maksimal 50 pilihan.</p>
@foreach ($stocks as $stock)
<div class="grid gap-2 rounded-lg border border-app-border p-3 sm:grid-cols-2" data-loan-row>
<label class="flex items-center gap-2"><input type="checkbox" data-loan-select class="size-4" @checked(collect(old('details', []))->contains(fn($d)=>is_array($d) && ($d['stock_id']??null)==$stock->id)) /> {{ $stock->item->name }} · {{ $stock->warehouse->name }} ({{ $stock->quantity_available }} {{ $stock->item->unit }})</label>
<div><input type="hidden" name="details[{{ $stock->id }}][stock_id]" value="{{ $stock->id }}" disabled data-loan-field /><input type="number" name="details[{{ $stock->id }}][quantity]" min="1" max="{{ $stock->quantity_available }}" value="{{ old('details.'.$stock->id.'.quantity',1) }}" disabled data-loan-field aria-label="Kuantitas {{ $stock->item->name }} {{ $stock->warehouse->name }}" class="w-full rounded-lg border border-app-border p-2" required /></div>
</div>
@endforeach
<noscript>Aktifkan JavaScript untuk memilih barang.</noscript>
<x-ui.button type="submit">Kirim pengajuan</x-ui.button>
<x-ui.button variant="secondary" :href="route('loans.index')">Batal</x-ui.button>
</form>
</x-ui.card>
</div>
@endsection
