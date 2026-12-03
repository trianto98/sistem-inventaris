@extends('layouts.app')
@section('title', 'Administrator')
@section('content')
<div class="space-y-6">
    <x-ui.page-heading title="Kelola Administrator" description="Khusus Superadmin." />
    <x-ui.card title="Tambah administrator">
        <form method="POST" action="{{ route('admin.system.admins.store') }}" class="grid gap-4 sm:grid-cols-2">
            @csrf
            <x-ui.input name="name" label="Nama" :required="true" />
            <x-ui.input name="email" label="Email" type="email" :required="true" />
            <x-ui.input name="password" label="Password" type="password" autocomplete="new-password" :required="true" :minlength="config('password-policy.min_length',8)" />
            <x-ui.input name="password_confirmation" label="Konfirmasi password" type="password" autocomplete="new-password" :required="true" />
            <div><x-ui.button type="submit">Tambah administrator</x-ui.button></div>
        </form>
    </x-ui.card>
    <x-ui.card title="Daftar administrator">
        @foreach ($admins as $admin)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-app-border py-4">
                <div class="min-w-0 break-words">
                    <p class="font-medium">{{ $admin->name }}</p>
                    <p class="text-sm text-app-muted">{{ $admin->email }}</p>
                    <x-ui.account-status :status="$admin->status" />
                </div>
                <form method="POST" action="{{ route('admin.system.admins.update',$admin) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $admin->isActive() ? 'inactive' : 'active' }}">
                    <x-ui.button type="submit" variant="secondary" data-confirm="Ubah status administrator ini?">{{ $admin->isActive() ? 'Nonaktifkan' : 'Aktifkan' }}</x-ui.button>
                </form>
            </div>
        @endforeach
        @if ($admins->isEmpty())
            <x-ui.empty-state title="Belum ada administrator" />
        @endif
        {{ $admins->links() }}
    </x-ui.card>
</div>
@endsection
