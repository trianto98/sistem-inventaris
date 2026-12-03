@extends('layouts.app')
@section('title', 'Transaksi Inventaris')
@section('content')
<div class="space-y-6">
<x-ui.page-heading title="Transaksi Inventaris" description="Riwayat peminjaman dan pengembalian.">
<x-slot:actions>
@if (!$admin)
<x-ui.button :href="route('loans.create')">Ajukan peminjaman</x-ui.button>
@endif
</x-slot:actions>
</x-ui.page-heading>
<x-ui.card title="Peminjaman">
<div class="divide-y divide-app-border">
@foreach ($loans as $loan)
<div class="flex flex-wrap items-center justify-between gap-3 py-4">
<div><p class="font-semibold">{{ $loan->loan_number }}</p><p class="text-sm text-app-muted">{{ $loan->user->name }} · Jatuh tempo {{ $loan->due_date->format('d/m/Y') }}</p></div>
<x-ui.loan-status :status="$loan->status" />
<x-ui.button variant="secondary" :href="route($admin ? 'admin.loans.show' : 'loans.show', $loan)">Detail</x-ui.button>
</div>
@endforeach
@if ($loans->isEmpty())
<x-ui.empty-state title="Belum ada peminjaman" />
@endif
</div>
{{ $loans->withQueryString()->links() }}
</x-ui.card>
<x-ui.card title="Pengembalian">
@foreach ($returns as $entry)
<div class="flex flex-wrap items-center justify-between gap-3 border-b border-app-border py-4">
<div><p class="font-semibold">{{ $entry->return_number }}</p><p class="text-sm text-app-muted">{{ $entry->loan->loan_number }}</p></div>
<x-ui.return-status :status="$entry->status" />
<x-ui.button variant="secondary" :href="route($admin ? 'admin.loans.show' : 'loans.show', $entry->loan)">Detail</x-ui.button>
</div>
@endforeach
@if ($returns->isEmpty())
<x-ui.empty-state title="Belum ada pengembalian" />
@endif
{{ $returns->withQueryString()->links() }}
</x-ui.card>
</div>
@endsection
