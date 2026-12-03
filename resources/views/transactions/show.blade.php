@extends('layouts.app')
@section('title', 'Detail Peminjaman')
@section('content')
<div class="space-y-6">
<x-ui.page-heading :title="$loan->loan_number" :description="$loan->user->name" />
<x-ui.button variant="secondary" :href="route($admin ? 'admin.transactions.index' : 'loans.index')">Kembali</x-ui.button>
<x-ui.card title="Informasi peminjaman">
<x-ui.loan-status :status="$loan->status" />
<p class="mt-3">Jatuh tempo: {{ $loan->due_date->format('d/m/Y') }}</p><p>Keperluan: {{ $loan->purpose }}</p><p>Catatan: {{ $loan->notes ?? '-' }}</p>
@if ($loan->rejection_reason)
<p>Alasan penolakan: {{ $loan->rejection_reason }}</p>
@endif
<div class="mt-4 divide-y divide-app-border">
@foreach ($loan->details as $detail)
<div class="py-3"><p class="font-semibold">{{ $detail->stock->item->name }} · {{ $detail->stock->warehouse->name }}</p><p>Dipinjam: {{ $detail->quantity }} | Dikembalikan: {{ $detail->quantity_returned }} | Sisa: {{ $detail->quantity - $detail->quantity_returned }}</p></div>
@endforeach
</div>
@if ($loan->status->value === 'pending')
@if ($admin)
<form method="POST" action="{{ route('admin.loans.decision', $loan) }}" class="mt-4 space-y-3">
@csrf
@method('PATCH')
<x-ui.textarea name="notes" label="Catatan / alasan penolakan" />
<x-ui.button type="submit" name="decision" value="approved" variant="success" data-confirm="Setujui peminjaman?">Setujui</x-ui.button>
<x-ui.button type="submit" name="decision" value="rejected" variant="danger" data-confirm="Tolak peminjaman?">Tolak</x-ui.button>
</form>
@else
<form method="POST" action="{{ route('loans.cancel', $loan) }}" class="mt-4">
@csrf
@method('PATCH')
<x-ui.button type="submit" variant="danger" data-confirm="Batalkan peminjaman?">Batalkan</x-ui.button>
</form>
@endif
@endif
</x-ui.card>
@if (!$admin && in_array($loan->status->value, ['approved','partially_returned'], true) && !$loan->returns->contains(fn($r)=>$r->status->value==='pending'))
<x-ui.card title="Ajukan pengembalian">
<form method="POST" action="{{ route('returns.store', $loan) }}" class="space-y-4">
@csrf
@foreach ($loan->details as $detail)
@if ($detail->quantity > $detail->quantity_returned)
<input type="hidden" name="details[{{ $detail->id }}][loan_detail_id]" value="{{ $detail->id }}" />
<label class="block">{{ $detail->stock->item->name }} · {{ $detail->stock->warehouse->name }} (sisa {{ $detail->quantity-$detail->quantity_returned }})
<input type="number" name="details[{{ $detail->id }}][quantity]" min="0" max="{{ $detail->quantity-$detail->quantity_returned }}" value="0" required class="block w-full rounded-lg border border-app-border p-2" />
</label>
@endif
@endforeach
<x-ui.textarea name="notes" label="Catatan pengembalian" />
<x-ui.button type="submit">Ajukan pengembalian</x-ui.button>
</form>
</x-ui.card>
@endif
<x-ui.card title="Riwayat pengembalian">
@foreach ($loan->returns as $entry)
<div class="space-y-3 border-b border-app-border py-4">
<p class="font-semibold">{{ $entry->return_number }}</p>
<x-ui.return-status :status="$entry->status" />
@foreach ($entry->details as $row)
<p>{{ $row->loanDetail->stock->item->name }}: {{ $row->quantity }}</p>
@endforeach
<p>{{ $entry->notes ?? '' }}</p>
<p>{{ $entry->rejection_reason ?? '' }}</p>
@if ($entry->status->value==='pending')
@if ($admin)
<form method="POST" action="{{ route('admin.returns.decision', $entry) }}" class="space-y-3">
@csrf
@method('PATCH')
<label class="block">Catatan / alasan penolakan<textarea name="notes" maxlength="1000" class="block w-full rounded-lg border border-app-border p-2"></textarea></label>
<x-ui.button type="submit" name="decision" value="approved" variant="success" data-confirm="Setujui pengembalian?">Setujui pengembalian</x-ui.button>
<x-ui.button type="submit" name="decision" value="rejected" variant="danger" data-confirm="Tolak pengembalian?">Tolak pengembalian</x-ui.button>
</form>
@else
<form method="POST" action="{{ route('returns.cancel', $entry) }}">
@csrf
@method('PATCH')
<x-ui.button type="submit" variant="danger" data-confirm="Batalkan pengembalian?">Batalkan pengembalian</x-ui.button>
</form>
@endif
@endif
</div>
@endforeach
@if ($loan->returns->isEmpty())
<x-ui.empty-state title="Belum ada pengembalian" />
@endif
</x-ui.card>
</div>
@endsection
