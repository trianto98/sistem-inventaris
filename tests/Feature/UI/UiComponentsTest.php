<?php

namespace Tests\Feature\UI;

use App\Enums\LoanStatus;
use App\Enums\ReturnStatus;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\Feature\Database\DatabaseTestCase;

class UiComponentsTest extends DatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $session = $this->app['session.store'];

        $session->start();

        $this->app['request']->setLaravelSession($session);
    }

    public function test_button_defaults_to_non_submit_type(): void
    {
        $html = Blade::render(
            '<x-ui.button>Simpan</x-ui.button>'
        );

        $this->assertStringContainsString(
            'type="button"',
            $html
        );

        $this->assertStringContainsString(
            'Simpan',
            $html
        );
    }

    public function test_button_supports_submit_type_and_variants(): void
    {
        $html = Blade::render(
            '<x-ui.button type="submit" variant="danger">
                Hapus
            </x-ui.button>'
        );

        $this->assertStringContainsString(
            'type="submit"',
            $html
        );

        $this->assertStringContainsString(
            'bg-red-700',
            $html
        );
    }

    public function test_button_can_render_internal_link(): void
    {
        $html = Blade::render(
            '<x-ui.button :href="route(\'dashboard\')">
                Dashboard
            </x-ui.button>'
        );

        $this->assertStringContainsString(
            '<a',
            $html
        );

        $this->assertStringContainsString(
            'href="'.route('dashboard').'"',
            $html
        );
    }

    public function test_disabled_link_has_no_navigation_target(): void
    {
        $html = Blade::render(
            '<x-ui.button
                :href="route(\'dashboard\')"
                :disabled="true"
            >
                Disabled
            </x-ui.button>'
        );

        $this->assertStringContainsString(
            'aria-disabled="true"',
            $html
        );

        $this->assertStringNotContainsString(
            'href=',
            $html
        );
    }

    public function test_badge_labels_are_escaped(): void
    {
        $label = '<script>alert("badge")</script>';

        $html = Blade::render(
            '<x-ui.badge :label="$label" />',
            ['label' => $label]
        );

        $this->assertStringContainsString(
            e($label),
            $html
        );

        $this->assertStringNotContainsString(
            $label,
            $html
        );
    }

    public function test_account_status_labels_are_preserved(): void
    {
        $statuses = [
            'active' => 'Aktif',
            'pending' => 'Menunggu persetujuan',
            'rejected' => 'Ditolak',
            'inactive' => 'Nonaktif',
            'unknown' => 'Tidak diketahui',
        ];

        foreach ($statuses as $status => $label) {
            $html = Blade::render(
                '<x-ui.account-status :status="$status" />',
                ['status' => $status]
            );

            $this->assertStringContainsString(
                $label,
                $html
            );
        }
    }

    public function test_loan_status_supports_enum_and_string_values(): void
    {
        foreach (LoanStatus::cases() as $status) {
            foreach ([$status, $status->value] as $value) {
                $html = Blade::render(
                    '<x-ui.loan-status :status="$value" />',
                    ['value' => $value]
                );

                $this->assertStringContainsString(
                    e($status->label()),
                    $html
                );
            }
        }
    }

    public function test_return_status_supports_enum_values(): void
    {
        foreach (ReturnStatus::cases() as $status) {
            $html = Blade::render(
                '<x-ui.return-status :status="$status" />',
                ['status' => $status]
            );

            $this->assertStringContainsString(
                e($status->label()),
                $html
            );
        }
    }

    public function test_unknown_transaction_status_has_safe_fallback(): void
    {
        $html = Blade::render(
            '<x-ui.loan-status status="invalid" />
             <x-ui.return-status status="invalid" />'
        );

        $this->assertSame(
            2,
            substr_count($html, 'Tidak diketahui')
        );
    }

    public function test_stock_status_handles_quantity_boundaries(): void
    {
        $scenarios = [
            [0, 0, 'Stok habis'],
            [0, 5, 'Stok habis'],
            [1, 5, 'Stok rendah'],
            [5, 5, 'Stok rendah'],
            [6, 5, 'Tersedia'],
            [-1, 5, 'Stok tidak valid'],
        ];

        foreach ($scenarios as [$quantity, $minimum, $label]) {
            $html = Blade::render(
                '<x-ui.stock-status
                    :quantity="$quantity"
                    :minimum="$minimum"
                />',
                [
                    'quantity' => $quantity,
                    'minimum' => $minimum,
                ]
            );

            $this->assertStringContainsString(
                $label,
                $html
            );
        }
    }

    public function test_alert_has_accessible_role(): void
    {
        $danger = Blade::render(
            '<x-ui.alert tone="danger">
                Error message
            </x-ui.alert>'
        );

        $success = Blade::render(
            '<x-ui.alert tone="success">
                Success message
            </x-ui.alert>'
        );

        $this->assertStringContainsString(
            'role="alert"',
            $danger
        );

        $this->assertStringContainsString(
            'role="status"',
            $success
        );
    }

    public function test_input_links_label_and_help_text(): void
    {
        $html = Blade::render(
            '<x-ui.input
                name="name"
                id="item-name"
                label="Nama barang"
                value="Laptop"
                help="Masukkan nama barang."
                required
            />'
        );

        $this->assertStringContainsString(
            'for="item-name"',
            $html
        );

        $this->assertStringContainsString(
            'id="item-name"',
            $html
        );

        $this->assertStringContainsString(
            'value="Laptop"',
            $html
        );

        $this->assertStringContainsString(
            'aria-describedby="item-name-help"',
            $html
        );

        $this->assertMatchesRegularExpression(
            '/<input\b[^>]*\brequired\b/s',
            $html
        );
    }

    public function test_input_preserves_old_value(): void
    {
        $this->withSession([
            '_old_input' => [
                'name' => 'Submitted item name',
            ],
        ]);

        $html = Blade::render(
            '<x-ui.input
                name="name"
                value="Original item name"
            />'
        );

        $this->assertStringContainsString(
            'value="Submitted item name"',
            $html
        );

        $this->assertStringNotContainsString(
            'Original item name',
            $html
        );
    }

    public function test_input_supports_named_error_bags(): void
    {
        $errors = new ViewErrorBag;

        $errors->put(
            'profile',
            new MessageBag([
                'name' => ['Nama wajib diisi.'],
            ])
        );

        $this->withSession([
            'errors' => $errors,
        ]);

        $html = Blade::render(
            '<x-ui.input
                name="name"
                error-bag="profile"
                help="Masukkan nama."
            />'
        );

        $this->assertStringContainsString(
            'aria-invalid="true"',
            $html
        );

        $this->assertStringContainsString(
            'aria-describedby="name-help name-error"',
            $html
        );

        $this->assertStringContainsString(
            'Nama wajib diisi.',
            $html
        );
    }

    public function test_sensitive_input_does_not_render_previous_value(): void
    {
        $this->withSession([
            '_old_input' => [
                'password' => 'PrivateOldInput',
            ],
        ]);

        $this->assertSame(
            'PrivateOldInput',
            old('password')
        );

        $html = Blade::render(
            '<x-ui.input
                name="password"
                type="password"
                value="PrivateDefaultValue"
            />'
        );

        $this->assertStringNotContainsString(
            'PrivateOldInput',
            $html
        );

        $this->assertStringNotContainsString(
            'PrivateDefaultValue',
            $html
        );
    }

    public function test_select_supports_selected_value_and_old_input(): void
    {
        $this->withSession([
            '_old_input' => [
                'category_id' => '2',
            ],
        ]);

        $html = Blade::render(
            '<x-ui.select
                name="category_id"
                :options="$options"
                :value="1"
            />',
            [
                'options' => [
                    1 => 'Elektronik',
                    2 => 'Peralatan Kantor',
                ],
            ]
        );

        $this->assertMatchesRegularExpression(
            '/<option\s+value="2"\s+selected\b/s',
            $html
        );
    }

    public function test_textarea_content_is_escaped(): void
    {
        $value = '</textarea><script>alert(1)</script>';

        $html = Blade::render(
            '<x-ui.textarea
                name="description"
                :value="$value"
            />',
            ['value' => $value]
        );

        $this->assertStringContainsString(
            e($value),
            $html
        );

        $this->assertStringNotContainsString(
            $value,
            $html
        );
    }

    public function test_checkbox_preserves_unchecked_old_input(): void
    {
        $this->withSession([
            '_old_input' => [
                'is_active' => '0',
            ],
        ]);

        $html = Blade::render(
            '<x-ui.checkbox
                name="is_active"
                label="Aktif"
                :checked="true"
            />'
        );

        $this->assertStringContainsString(
            'type="hidden"',
            $html
        );

        $this->assertStringContainsString(
            'value="0"',
            $html
        );

        $this->assertDoesNotMatchRegularExpression(
            '/<input\b[^>]*\bchecked\b/s',
            $html
        );
    }

    public function test_table_renders_accessible_caption_and_header(): void
    {
        $html = Blade::render(
            '<x-ui.table caption="Daftar barang">

                <x-slot:head>
                    <tr>
                        <th scope="col">Nama</th>
                    </tr>
                </x-slot:head>

                <tr>
                    <td>Laptop</td>
                </tr>

            </x-ui.table>'
        );

        $this->assertStringContainsString(
            '<thead',
            $html
        );

        $this->assertStringContainsString(
            '<tbody',
            $html
        );

        $this->assertStringContainsString(
            'aria-label="Daftar barang"',
            $html
        );

        $this->assertStringContainsString(
            'overflow-x-auto',
            $html
        );
    }

    public function test_page_heading_supports_actions_slot(): void
    {
        $html = Blade::render(
            '<x-ui.page-heading title="Master Barang">

                <x-slot:actions>
                    <x-ui.button>Tambah barang</x-ui.button>
                </x-slot:actions>

            </x-ui.page-heading>'
        );

        $this->assertStringContainsString(
            '<h1',
            $html
        );

        $this->assertStringContainsString(
            'Master Barang',
            $html
        );

        $this->assertStringContainsString(
            'Tambah barang',
            $html
        );
    }

    public function test_confirmation_dialog_has_accessible_structure(): void
    {
        $html = Blade::render(
            '<x-ui.confirm-dialog id="test-confirm" />'
        );

        $this->assertStringContainsString(
            '<dialog',
            $html
        );

        $this->assertStringContainsString(
            'aria-labelledby="test-confirm-title"',
            $html
        );

        $this->assertStringContainsString(
            'aria-describedby="test-confirm-description"',
            $html
        );

        $this->assertStringContainsString(
            'method="dialog"',
            $html
        );

        $this->assertStringContainsString(
            'value="confirm"',
            $html
        );

        $this->assertStringContainsString(
            'value="cancel"',
            $html
        );
    }

    public function test_warehouse_chart_handles_empty_and_zero_quantities(): void
    {
        $empty = Blade::render(
            '<x-ui.warehouse-stock-chart
                :warehouses="$warehouses"
            />',
            ['warehouses' => collect()]
        );

        $this->assertStringContainsString(
            'Belum ada gudang aktif',
            $empty
        );

        $zeroStock = Blade::render(
            '<x-ui.warehouse-stock-chart
                :warehouses="$warehouses"
            />',
            [
                'warehouses' => collect([
                    (object) [
                        'name' => 'Gudang kosong',
                        'available_quantity' => 0,
                    ],
                ]),
            ]
        );

        $this->assertStringContainsString(
            'Gudang kosong',
            $zeroStock
        );

        $this->assertStringContainsString(
            'width: 0%',
            $zeroStock
        );
    }

    public function test_development_preview_route_is_not_registered_in_testing(): void
    {
        $this->assertTrue(
            app()->environment('testing')
        );

        $this->assertFalse(
            Route::has('dev.ui-preview')
        );

        $superadmin = $this->createUser('superadmin');

        $this->actingAs($superadmin)
            ->get('/dev/ui-preview')
            ->assertNotFound();
    }
}
