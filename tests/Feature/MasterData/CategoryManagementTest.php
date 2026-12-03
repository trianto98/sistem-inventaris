<?php

namespace Tests\Feature\MasterData;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Services\MasterData\CategoryService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Database\DatabaseTestCase;

class CategoryManagementTest extends DatabaseTestCase
{
    private const ROUTE = 'admin.master-data.categories.';

    private function payload(array $overrides = []): array
    {
        return array_replace([
            'code' => 'CAT-TEST',
            'name' => 'Kategori Pengujian',
            'description' => 'Deskripsi pengujian.',
            'is_active' => '1',
        ], $overrides);
    }

    private function createCategory(
        array $overrides = []
    ): Category {
        return Category::create(
            $this->payload($overrides)
        );
    }

    public function test_guest_cannot_access_category_list(): void
    {
        $this->get(route(self::ROUTE.'index'))
            ->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_manage_categories(): void
    {
        $user = $this->createUser('user');

        $category = Category::firstOrFail();

        $this->actingAs($user);

        $this->get(route(self::ROUTE.'index'))
            ->assertForbidden();

        $this->get(route(self::ROUTE.'create'))
            ->assertForbidden();

        $this->get(route(self::ROUTE.'show', $category))
            ->assertForbidden();

        $this->get(route(self::ROUTE.'edit', $category))
            ->assertForbidden();

        $this->post(
            route(self::ROUTE.'store'),
            $this->payload()
        )->assertForbidden();

        $this->patch(
            route(self::ROUTE.'update', $category),
            $this->payload()
        )->assertForbidden();

        $this->delete(
            route(self::ROUTE.'destroy', $category)
        )->assertForbidden();
    }

    public function test_inactive_admin_cannot_create_category(): void
    {
        $admin = $this->createUser(
            'admin',
            'inactive'
        );

        $this->actingAs($admin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload()
            )
            ->assertRedirect(route('account.status'));

        $this->assertDatabaseMissing('categories', [
            'code' => 'CAT-TEST',
        ]);
    }

    public function test_administrators_can_view_category_list(): void
    {
        foreach (['admin', 'superadmin'] as $role) {
            $administrator = $this->createUser($role);

            $this->actingAs($administrator)
                ->get(route(self::ROUTE.'index'))
                ->assertOk()
                ->assertViewIs(
                    'admin.master-data.categories.index'
                )
                ->assertSee('Master Kategori')
                ->assertSee('CAT-001')
                ->assertSee('Elektronik')
                ->assertSee('id="app-sidebar"', false)
                ->assertViewHas('statistics', [
                    'total' => 5,
                    'active' => 5,
                    'inactive' => 0,
                ]);
        }
    }

    public function test_category_search_is_case_insensitive(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'index', [
                'search' => 'elektronik',
            ]))
            ->assertOk()
            ->assertViewHas(
                'categories',
                fn ($categories) => $categories->total() === 1
                    && $categories->first()->code === 'CAT-001'
            );
    }

    public function test_category_status_filter_works(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'index', [
                'status' => 'inactive',
            ]))
            ->assertOk()
            ->assertViewHas(
                'categories',
                fn ($categories) => $categories->total() === 1
                    && $categories->first()->id === $category->id
            );
    }

    public function test_category_list_is_paginated(): void
    {
        $admin = $this->createUser('admin');

        for ($i = 1; $i <= 12; $i++) {
            $this->createCategory([
                'code' => 'PAGE-'.$i,
                'name' => 'Pagination Category '.$i,
            ]);
        }

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'index'))
            ->assertOk()
            ->assertViewHas(
                'categories',
                fn ($categories) => $categories->total() === 17
                    && $categories->count() === 10
            );
    }

    public function test_admin_can_open_create_form(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'create'))
            ->assertOk()
            ->assertSee('Tambah kategori')
            ->assertSee('name="_token"', false)
            ->assertSee('name="code"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="is_active"', false);
    }

    public function test_admin_can_create_category(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload([
                    'code' => ' cat-test ',
                ])
            )
            ->assertSessionHasNoErrors();

        $category = Category::where(
            'code',
            'CAT-TEST'
        )->firstOrFail();

        $this->assertSame(
            'Kategori Pengujian',
            $category->name
        );

        $this->assertTrue($category->is_active);
    }

    public function test_superadmin_can_create_category(): void
    {
        $superadmin = $this->createUser('superadmin');

        $this->actingAs($superadmin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload()
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('categories', [
            'code' => 'CAT-TEST',
        ]);
    }

    public function test_required_fields_are_validated(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(route(self::ROUTE.'store'), [])
            ->assertSessionHasErrors([
                'code',
                'name',
                'is_active',
            ]);
    }

    public function test_duplicate_code_is_rejected(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload([
                    'code' => 'cat-001',
                ])
            )
            ->assertSessionHasErrors('code');

        $this->assertSame(5, Category::count());
    }

    public function test_duplicate_name_is_rejected(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload([
                    'name' => 'Elektronik',
                ])
            )
            ->assertSessionHasErrors('name');
    }

    public function test_invalid_category_code_is_rejected(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload([
                    'code' => 'INVALID CODE!',
                ])
            )
            ->assertSessionHasErrors('code');
    }

    public function test_category_detail_displays_related_items(): void
    {
        $admin = $this->createUser('admin');

        $category = Category::where(
            'code',
            'CAT-001'
        )->firstOrFail();

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'show', $category))
            ->assertOk()
            ->assertSee('Laptop ThinkPad')
            ->assertSee('Monitor 24 Inch');
    }

    public function test_admin_can_open_edit_form(): void
    {
        $admin = $this->createUser('admin');

        $category = Category::firstOrFail();

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'edit', $category))
            ->assertOk()
            ->assertSee('Edit kategori')
            ->assertSee($category->code)
            ->assertSee('value="PATCH"', false);
    }

    public function test_category_can_keep_own_code_and_name(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $this->payload([
                    'description' => 'Deskripsi diperbarui.',
                ])
            )
            ->assertSessionHasNoErrors()
            ->assertRedirect(
                route(self::ROUTE.'show', $category)
            );

        $this->assertSame(
            'Deskripsi diperbarui.',
            $category->fresh()->description
        );
    }

    public function test_category_cannot_use_another_category_code(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $this->payload([
                    'code' => 'CAT-001',
                ])
            )
            ->assertSessionHasErrors('code');
    }

    public function test_category_can_be_deactivated_and_reactivated(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $this->actingAs($admin);

        $this->patch(
            route(self::ROUTE.'update', $category),
            $this->payload(['is_active' => '0'])
        )->assertSessionHasNoErrors();

        $this->assertFalse(
            $category->fresh()->is_active
        );

        $this->patch(
            route(self::ROUTE.'update', $category),
            $this->payload(['is_active' => '1'])
        )->assertSessionHasNoErrors();

        $this->assertTrue(
            $category->fresh()->is_active
        );
    }

    public function test_category_with_allocated_stock_cannot_be_deactivated(): void
    {
        $admin = $this->createUser('admin');

        $category = Category::where(
            'code',
            'CAT-001'
        )->firstOrFail();

        $stock = $this->findStock();

        $stock->update([
            'quantity_available' => $stock->quantity_total - 1,
        ]);

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $category->only([
                    'code',
                    'name',
                    'description',
                ]) + ['is_active' => '0']
            )
            ->assertSessionHasErrors('is_active');

        $this->assertTrue(
            $category->fresh()->is_active
        );
    }

    public function test_category_with_pending_loan_cannot_be_deactivated(): void
    {
        $admin = $this->createUser('admin');

        $user = $this->createUser('user');

        $stock = $this->findStock();

        $category = $stock->item->category;

        $loan = Loan::create([
            'loan_number' => 'LON-CATEGORY-TEST',
            'user_id' => $user->id,
            'loan_date' => today(),
            'due_date' => today()->addDays(3),
            'purpose' => 'Category deactivation test.',
        ]);

        $loan->details()->create([
            'stock_id' => $stock->id,
            'quantity' => 1,
        ]);

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $category->only([
                    'code',
                    'name',
                    'description',
                ]) + ['is_active' => '0']
            )
            ->assertSessionHasErrors('is_active');

        $this->assertTrue(
            $category->fresh()->is_active
        );
    }

    public function test_active_category_cannot_be_deleted(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $this->actingAs($admin)
            ->delete(
                route(self::ROUTE.'destroy', $category)
            )
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_used_category_cannot_be_deleted(): void
    {
        $admin = $this->createUser('admin');

        $category = Category::where(
            'code',
            'CAT-001'
        )->firstOrFail();

        $category->update([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete(
                route(self::ROUTE.'destroy', $category)
            )
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_unused_inactive_category_can_be_deleted(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete(
                route(self::ROUTE.'destroy', $category)
            )
            ->assertRedirect(
                route(self::ROUTE.'index')
            );

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    public function test_category_creation_generates_activity_log(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->post(
                route(self::ROUTE.'store'),
                $this->payload()
            )
            ->assertSessionHasNoErrors();

        $category = Category::where(
            'code',
            'CAT-TEST'
        )->firstOrFail();

        $log = ActivityLog::where(
            'action',
            'category_created'
        )->firstOrFail();

        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($category->id, $log->subject_id);
        $this->assertSame('master_data', $log->module);
        $this->assertNull($log->old_values);

        $this->assertSame(
            'CAT-TEST',
            $log->new_values['code']
        );
    }

    public function test_category_update_generates_activity_log(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $this->payload([
                    'name' => 'Updated Category',
                ])
            )
            ->assertSessionHasNoErrors();

        $log = ActivityLog::where(
            'action',
            'category_updated'
        )->firstOrFail();

        $this->assertSame(
            'Kategori Pengujian',
            $log->old_values['name']
        );

        $this->assertSame(
            'Updated Category',
            $log->new_values['name']
        );
    }

    public function test_category_deletion_preserves_audit_history(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->delete(
                route(self::ROUTE.'destroy', $category)
            )
            ->assertSessionHasNoErrors();

        $log = ActivityLog::where(
            'action',
            'category_deleted'
        )->firstOrFail();

        $this->assertSame(
            $category->id,
            $log->subject_id
        );

        $this->assertSame(
            'CAT-TEST',
            $log->old_values['code']
        );

        $this->assertNull($log->new_values);
    }

    public function test_unchanged_category_does_not_create_update_log(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $this->payload()
            )
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'category_updated',
            'subject_id' => $category->id,
        ]);
    }

    public function test_service_rejects_regular_user(): void
    {
        $user = $this->createUser('user');

        try {
            app(CategoryService::class)->create(
                $user,
                $this->payload()
            );

            $this->fail(
                'Regular user should not create a category.'
            );
        } catch (HttpException $exception) {
            $this->assertSame(
                403,
                $exception->getStatusCode()
            );
        }

        $this->assertDatabaseMissing('categories', [
            'code' => 'CAT-TEST',
        ]);
    }

    public function test_category_output_is_escaped(): void
    {
        $admin = $this->createUser('admin');

        $unsafe = '<script>alert("category")</script>';

        $category = $this->createCategory([
            'description' => $unsafe,
        ]);

        $this->actingAs($admin)
            ->get(route(self::ROUTE.'show', $category))
            ->assertOk()
            ->assertSee($unsafe)
            ->assertDontSee($unsafe, false);
    }

    public function test_category_changes_do_not_modify_stock(): void
    {
        $admin = $this->createUser('admin');

        $category = $this->createCategory();

        $before = [
            Stock::count(),
            Stock::sum('quantity_total'),
            Stock::sum('quantity_available'),
            StockMovement::count(),
        ];

        $this->actingAs($admin)
            ->patch(
                route(self::ROUTE.'update', $category),
                $this->payload([
                    'is_active' => '0',
                ])
            )
            ->assertSessionHasNoErrors();

        $this->delete(
            route(self::ROUTE.'destroy', $category)
        )->assertSessionHasNoErrors();

        $after = [
            Stock::count(),
            Stock::sum('quantity_total'),
            Stock::sum('quantity_available'),
            StockMovement::count(),
        ];

        $this->assertSame($before, $after);
    }
}
