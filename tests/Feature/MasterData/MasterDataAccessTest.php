<?php

namespace Tests\Feature\MasterData;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\MasterData\MasterDataAccess;
use Illuminate\Support\Facades\Route;
use Tests\Feature\Database\DatabaseTestCase;

class MasterDataAccessTest extends DatabaseTestCase
{
    public function test_guest_cannot_access_master_data(): void
    {
        $this->get(route('admin.master-data.index'))
            ->assertRedirect(route('login'));
    }

    public function test_active_admin_can_access_master_data(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.master-data.index'))
            ->assertOk()
            ->assertViewIs('admin.master-data.index')
            ->assertSee('id="master-data-page"', false);
    }

    public function test_active_superadmin_can_access_master_data(): void
    {
        $superadmin = $this->createUser('superadmin');

        $this->actingAs($superadmin)
            ->get(route('admin.master-data.index'))
            ->assertOk()
            ->assertViewIs('admin.master-data.index');
    }

    public function test_regular_user_cannot_access_master_data(): void
    {
        $user = $this->createUser('user');

        $this->actingAs($user)
            ->get(route('admin.master-data.index'))
            ->assertForbidden();
    }

    public function test_pending_admin_cannot_access_master_data(): void
    {
        $admin = $this->createUser('admin', 'pending');

        $this->actingAs($admin)
            ->get(route('admin.master-data.index'))
            ->assertRedirect(route('account.status'));
    }

    public function test_inactive_superadmin_cannot_access_master_data(): void
    {
        $superadmin = $this->createUser(
            'superadmin',
            'inactive'
        );

        $this->actingAs($superadmin)
            ->get(route('admin.master-data.index'))
            ->assertRedirect(route('account.status'));
    }

    public function test_master_data_statistics_match_seeded_inventory(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.master-data.index'))
            ->assertOk()
            ->assertViewHas('statistics', [
                'categories' => 5,
                'warehouses' => 3,
                'items' => 10,
                'stocks' => 12,
            ]);
    }

    public function test_statistics_include_inactive_master_data(): void
    {
        $admin = $this->createUser('admin');

        Category::where('code', 'CAT-001')->update([
            'is_active' => false,
        ]);

        Warehouse::where('code', 'WH-001')->update([
            'is_active' => false,
        ]);

        Item::where('code', 'ITM-001')->update([
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.master-data.index'))
            ->assertOk()
            ->assertViewHas('statistics', [
                'categories' => 5,
                'warehouses' => 3,
                'items' => 10,
                'stocks' => 12,
            ]);
    }

    public function test_administrator_can_see_master_data_navigation(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(
                'href="'.route('admin.master-data.index').'"',
                false
            );
    }

    public function test_regular_user_cannot_see_master_data_navigation(): void
    {
        $user = $this->createUser('user');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(
                'href="'.route('admin.master-data.index').'"',
                false
            );
    }

    public function test_master_data_uses_shared_application_layout(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('admin.master-data.index'))
            ->assertOk()
            ->assertSee('id="app-sidebar"', false)
            ->assertSee('id="app-navbar"', false)
            ->assertSee('id="notification-dropdown"', false)
            ->assertSee('id="profile-dropdown"', false)
            ->assertSee('id="master-data-modules"', false);
    }

    public function test_master_data_access_service_checks_role_and_status(): void
    {
        $access = app(MasterDataAccess::class);

        $this->assertTrue(
            $access->allows($this->createUser('admin'))
        );

        $this->assertTrue(
            $access->allows($this->createUser('superadmin'))
        );

        $this->assertFalse(
            $access->allows($this->createUser('user'))
        );

        $this->assertFalse(
            $access->allows(
                $this->createUser('admin', 'inactive')
            )
        );

        $this->assertFalse(
            $access->allows(
                $this->createUser('superadmin', 'pending')
            )
        );
    }

    public function test_all_master_data_modules_have_valid_navigation_links(): void
    {
        $admin = $this->createUser('admin');

        $routes = [
            'admin.master-data.categories.index',
            'admin.master-data.warehouses.index',
            'admin.master-data.items.index',
            'admin.master-data.stocks.index',
            'admin.master-data.stock-movements.index',
            'catalog.index',
        ];

        $response = $this->actingAs($admin)
            ->get(route('admin.master-data.index'));

        $response->assertOk()
            ->assertDontSee('Dalam pengembangan')
            ->assertSee('Kategori barang')
            ->assertSee('Gudang')
            ->assertSee('Mutasi stok');

        foreach ($routes as $routeName) {
            $this->assertTrue(
                Route::has($routeName)
            );

            $response->assertSee(
                'href="'.route($routeName).'"',
                false
            );

            $this->get(route($routeName))
                ->assertOk();
        }
    }

    public function test_opening_master_data_does_not_modify_inventory(): void
    {
        $admin = $this->createUser('admin');

        $before = [
            'categories' => Category::count(),
            'warehouses' => Warehouse::count(),
            'items' => Item::count(),
            'stocks' => Stock::count(),
            'total' => Stock::sum('quantity_total'),
            'available' => Stock::sum('quantity_available'),
            'movements' => StockMovement::count(),
            'activity_logs' => ActivityLog::count(),
        ];

        $this->actingAs($admin)
            ->get(route('admin.master-data.index'))
            ->assertOk();

        $after = [
            'categories' => Category::count(),
            'warehouses' => Warehouse::count(),
            'items' => Item::count(),
            'stocks' => Stock::count(),
            'total' => Stock::sum('quantity_total'),
            'available' => Stock::sum('quantity_available'),
            'movements' => StockMovement::count(),
            'activity_logs' => ActivityLog::count(),
        ];

        $this->assertSame($before, $after);
    }
}
