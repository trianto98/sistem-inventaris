@extends('layouts.app')
@section('title', 'Activity Log')
@section('content')
<div class="space-y-6">
    <x-ui.page-heading title="Activity Log" description="Riwayat tindakan sistem, khusus Superadmin." />
    <x-ui.card title="Riwayat aktivitas">
        <form method="GET" action="{{ route('admin.system.logs') }}" class="mb-4 flex flex-wrap items-end gap-3">
            <x-ui.input name="module" label="Modul (opsional)" :value="$module" />
            <x-ui.button type="submit">Filter</x-ui.button>
        </form>
        <x-ui.table caption="Activity Log" min-width="lg">
            <x-slot:head><tr class="bg-slate-50 text-left"><th class="p-3">Waktu</th><th class="p-3">Actor</th><th class="p-3">Modul</th><th class="p-3">Aksi</th><th class="p-3">Deskripsi</th></tr></x-slot:head>
            @foreach ($logs as $log)
                <tr class="border-b border-app-border"><td class="p-3">{{ $log->occurred_at }}</td><td class="p-3">{{ $log->actor?->name ?? 'Sistem' }}</td><td class="p-3">{{ $log->module }}</td><td class="p-3">{{ $log->action }}</td><td class="p-3">{{ $log->description }}</td></tr>
            @endforeach
        </x-ui.table>
        @if ($logs->isEmpty())
            <x-ui.empty-state title="Belum ada aktivitas" />
        @endif
        <div class="mt-4">{{ $logs->links() }}</div>
    </x-ui.card>
</div>
@endsection
