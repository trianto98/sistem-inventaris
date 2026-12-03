@php
    $actor = auth()->user();

    $modules = [
        ['label' => 'Stok', 'route' => 'admin.master-data.stocks.index', 'pattern' => 'admin.master-data.stocks.*'],
        ['label' => 'Mutasi Stok', 'route' => 'admin.master-data.stock-movements.index', 'pattern' => 'admin.master-data.stock-movements.*'],
        ['label' => 'Gudang', 'route' => 'admin.master-data.warehouses.index', 'pattern' => 'admin.master-data.warehouses.*'],
        ['label' => 'Barang', 'route' => 'admin.master-data.items.index', 'pattern' => 'admin.master-data.items.*'],
        [
            'label' => 'Kategori',
            'route' => 'admin.master-data.categories.index',
            'pattern' => 'admin.master-data.categories.*',
        ],
    ];
@endphp

@if ($actor && $actor->isActive()
    && ($actor->isAdmin() || $actor->isSuperadmin()))

    <x-layout.sidebar-link
        :href="route('admin.master-data.index')"
        :active="request()->routeIs('admin.master-data.index')"
    >

        <svg
            viewBox="0 0 24 24"
            class="size-5 shrink-0"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <ellipse cx="12" cy="5" rx="8" ry="3"/>
            <path d="M4 5v7c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>
            <path d="M4 12v7c0 1.7 3.6 3 8 3s8-1.3 8-3v-7"/>
        </svg>

        <span>Master Data</span>

    </x-layout.sidebar-link>

    <div class="space-y-1 pl-4">

        @foreach ($modules as $module)

            @if (\Illuminate\Support\Facades\Route::has($module['route']))

                <x-layout.sidebar-link
                    :href="route($module['route'])"
                    :active="request()->routeIs($module['pattern'])"
                >

                    <svg
                        viewBox="0 0 24 24"
                        class="size-4 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M20 12 12 20 4 12V4h8z"/>
                        <circle cx="8.5" cy="8.5" r="1"/>
                    </svg>

                    <span>{{ $module['label'] }}</span>

                </x-layout.sidebar-link>

            @endif

        @endforeach

    </div>

@endif
