@extends('layouts.app')

@section('title', 'UI Preview')

@section('breadcrumb')

    <a
        href="{{ route('dashboard') }}"
        class="hover:text-brand-blue hover:underline"
    >
        Beranda
    </a>

    <span class="mx-2" aria-hidden="true">/</span>

    <span aria-current="page">UI Preview</span>

@endsection

@section('content')

    <div id="ui-preview-page" class="space-y-6">

        <x-ui.page-heading
            title="UI Component Library"
            description="Preview komponen Sistem Inventaris."
        >
            <x-slot:actions>

                <x-ui.button
                    variant="secondary"
                    :href="route('dashboard')"
                >
                    Kembali ke Dashboard
                </x-ui.button>

            </x-slot:actions>
        </x-ui.page-heading>

        <x-ui.alert tone="info" title="Development only">
            Halaman ini hanya tersedia pada environment local.
            Seluruh data merupakan contoh tampilan.
        </x-ui.alert>

        {{-- Buttons --}}
        <x-ui.card title="Buttons">

            <div class="flex flex-wrap items-center gap-3">

                <x-ui.button>Primary</x-ui.button>

                <x-ui.button variant="secondary">
                    Secondary
                </x-ui.button>

                <x-ui.button variant="success">
                    Success
                </x-ui.button>

                <x-ui.button variant="danger">
                    Danger
                </x-ui.button>

                <x-ui.button variant="ghost">
                    Ghost
                </x-ui.button>

                <x-ui.button :disabled="true">
                    Disabled
                </x-ui.button>

            </div>

            <div class="mt-5 flex flex-wrap items-center gap-3">

                <x-ui.button size="sm">Small</x-ui.button>

                <x-ui.button size="md">Medium</x-ui.button>

                <x-ui.button size="lg">Large</x-ui.button>

            </div>

        </x-ui.card>

        {{-- Status --}}
        <x-ui.card title="Status badges">

            <div class="space-y-5">

                <div class="space-y-3">

                    <h3 class="text-sm font-semibold">
                        Account Status
                    </h3>

                    <div class="flex flex-wrap gap-2">

                        @foreach ([
                            'active',
                            'pending',
                            'rejected',
                            'inactive',
                        ] as $status)

                            <x-ui.account-status
                                :status="$status"
                            />

                        @endforeach

                    </div>

                </div>

                <div class="space-y-3">

                    <h3 class="text-sm font-semibold">
                        Loan Status
                    </h3>

                    <div class="flex flex-wrap gap-2">

                        @foreach (\App\Enums\LoanStatus::cases() as $status)

                            <x-ui.loan-status
                                :status="$status"
                            />

                        @endforeach

                    </div>

                </div>

                <div class="space-y-3">

                    <h3 class="text-sm font-semibold">
                        Return Status
                    </h3>

                    <div class="flex flex-wrap gap-2">

                        @foreach (\App\Enums\ReturnStatus::cases() as $status)

                            <x-ui.return-status
                                :status="$status"
                            />

                        @endforeach

                    </div>

                </div>

                <div class="space-y-3">

                    <h3 class="text-sm font-semibold">
                        Stock Status
                    </h3>

                    <div class="flex flex-wrap gap-2">

                        <x-ui.stock-status
                            :quantity="10"
                            :minimum="3"
                        />

                        <x-ui.stock-status
                            :quantity="2"
                            :minimum="2"
                        />

                        <x-ui.stock-status
                            :quantity="0"
                            :minimum="1"
                        />

                    </div>

                </div>

            </div>

        </x-ui.card>

        {{-- Alerts --}}
        <x-ui.card title="Alerts">

            <div class="space-y-3">

                <x-ui.alert tone="success">
                    Data berhasil disimpan.
                </x-ui.alert>

                <x-ui.alert tone="danger">
                    Periksa kembali informasi yang dimasukkan.
                </x-ui.alert>

                <x-ui.alert tone="warning">
                    Kuantitas stok mencapai batas minimum.
                </x-ui.alert>

                <x-ui.alert tone="info">
                    Informasi terbaru dari sistem.
                </x-ui.alert>

            </div>

        </x-ui.card>

        {{-- Form controls --}}
        <x-ui.card
            title="Form controls"
            description="Contoh input, select, textarea, dan checkbox."
        >

            <div class="grid gap-5 sm:grid-cols-2">

                <x-ui.input
                    id="preview-name"
                    name="preview_name"
                    label="Nama barang"
                    value="Laptop ThinkPad"
                    required
                    help="Masukkan nama barang inventaris."
                />

                <x-ui.input
                    id="preview-code"
                    name="preview_code"
                    label="Kode barang"
                    value="ITM-001"
                    readonly
                />

                <x-ui.input
                    id="preview-quantity"
                    name="preview_quantity"
                    type="number"
                    label="Kuantitas"
                    :value="10"
                    min="0"
                />

                <x-ui.select
                    id="preview-category"
                    name="preview_category"
                    label="Kategori"
                    :options="[
                        1 => 'Elektronik',
                        2 => 'Peralatan Kantor',
                        3 => 'Peralatan Jaringan',
                    ]"
                    :value="1"
                    required
                />

                <div class="sm:col-span-2">

                    <x-ui.textarea
                        name="preview_description"
                        label="Deskripsi"
                        value="Contoh deskripsi barang inventaris."
                        :rows="3"
                    />

                </div>

                <x-ui.checkbox
                    name="preview_active"
                    label="Barang aktif"
                    :checked="true"
                />

                <x-ui.input
                    name="preview_disabled"
                    label="Disabled field"
                    value="Tidak dapat diubah"
                    disabled
                />

            </div>

        </x-ui.card>

        {{-- Table --}}
        <x-ui.card title="Data table">

            <x-ui.table caption="Contoh daftar barang">

                <x-slot:head>

                    <tr>

                        <th scope="col" class="px-4 py-3">
                            Kode
                        </th>

                        <th scope="col" class="px-4 py-3">
                            Nama barang
                        </th>

                        <th scope="col" class="px-4 py-3">
                            Status
                        </th>

                        <th scope="col" class="px-4 py-3">
                            Aksi
                        </th>

                    </tr>

                </x-slot:head>

                @foreach ([
                    ['ITM-001', 'Laptop ThinkPad'],
                    ['ITM-002', 'Monitor 24 Inch'],
                    ['ITM-003', 'Printer'],
                ] as [$code, $name])

                    <tr class="hover:bg-slate-50">

                        <td class="px-4 py-4">
                            {{ $code }}
                        </td>

                        <td class="px-4 py-4">
                            {{ $name }}
                        </td>

                        <td class="px-4 py-4">
                            <x-ui.account-status status="active" />
                        </td>

                        <td class="px-4 py-4">

                            <x-ui.button
                                size="sm"
                                variant="secondary"
                                :disabled="true"
                            >
                                Edit
                            </x-ui.button>

                        </td>

                    </tr>

                @endforeach

            </x-ui.table>

        </x-ui.card>

        {{-- Existing components --}}
        <div class="grid gap-6 sm:grid-cols-2">

            <x-ui.stat-card
                label="Contoh statistik"
                :value="154"
                description="Contoh agregat kuantitas"
                tone="blue"
            />

            <x-ui.card>

                <x-ui.empty-state
                    title="Belum ada data"
                    description="Data akan ditampilkan setelah tersedia."
                />

            </x-ui.card>

        </div>

        {{-- Confirmation dialog --}}
        <x-ui.card
            title="Confirmation dialog"
            description="Konfirmasi hanya memuat ulang halaman preview."
        >

            <form
                method="GET"
                action="{{ route('dev.ui-preview') }}"
                data-confirm-dialog-target="preview-confirm-dialog"
                data-confirm-message="Lanjutkan pengujian dialog?"
            >

                <x-ui.button
                    type="submit"
                    variant="danger"
                >
                    Uji confirmation dialog
                </x-ui.button>

            </form>

            <x-ui.confirm-dialog
                id="preview-confirm-dialog"
                title="Konfirmasi pengujian"
                message="Tindakan ini hanya memuat ulang halaman preview. Tidak ada data yang akan diubah."
                confirm-label="Lanjutkan"
                cancel-label="Batal"
            />

        </x-ui.card>

    </div>

@endsection
