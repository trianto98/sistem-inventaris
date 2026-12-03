<?php

namespace Tests\Feature\Dashboard;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\DashboardService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Database\DatabaseTestCase;

class AdminDashboardTest extends DatabaseTestCase
{
    public function test_admin_can_view_operational_dashboard(): void
    {
        $admin = $this->createUser('admin');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Dashboard Admin')
            ->assertSee('id="admin-dashboard"', false)
            ->assertSee('Ringkasan Operasional')
            ->assertSee('Antrian persetujuan')
            ->assertSee('Barang membutuhkan perhatian');
    }

    public function test_admin_statistics_match_seeded_inventory(): void
    {
        $admin = $this->createUser('admin');

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $this->assertSame([
            'active_items' => 10,
            'available_quantity' => 154,
            'active_warehouses' => 3,
            'active_loans' => 0,
        ], $dashboard['statistics']);
    }

    public function test_admin_warehouse_statistics_are_correct(): void
    {
        $admin = $this->createUser('admin');

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $quantities = $dashboard['warehouseStocks']
            ->mapWithKeys(fn ($warehouse) => [
                $warehouse->code => (int) $warehouse->available_quantity,
            ])
            ->all();

        $this->assertSame(22, $quantities['WH-001']);
        $this->assertSame(87, $quantities['WH-002']);
        $this->assertSame(45, $quantities['WH-003']);

        $this->assertSame(154, array_sum($quantities));
    }

    public function test_admin_stock_alerts_are_ordered_by_priority(): void
    {
        $admin = $this->createUser('admin');

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $alerts = $dashboard['stockAlerts'];

        $this->assertCount(2, $alerts);

        $this->assertSame(
            'ITM-009',
            $alerts->first()->item->code
        );

        $this->assertTrue(
            $alerts->first()->isOutOfStock()
        );

        $this->assertSame(
            'ITM-006',
            $alerts->last()->item->code
        );

        $this->assertTrue(
            $alerts->last()->isLowStock()
        );

        $this->assertSame(
            1,
            $dashboard['attention']['low_stocks']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['out_of_stocks']
        );
    }

    public function test_inactive_records_are_excluded_from_stock_alerts(): void
    {
        $admin = $this->createUser('admin');

        Item::where('code', 'ITM-009')
            ->update(['is_active' => false]);

        Warehouse::where('code', 'WH-002')
            ->update(['is_active' => false]);

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $this->assertCount(
            0,
            $dashboard['stockAlerts']
        );

        $this->assertSame(
            0,
            $dashboard['attention']['low_stocks']
        );

        $this->assertSame(
            0,
            $dashboard['attention']['out_of_stocks']
        );
    }

    public function test_inactive_categories_are_excluded_from_stock_alerts(): void
    {
        $admin = $this->createUser('admin');

        Category::where('code', 'CAT-004')
            ->update(['is_active' => false]);

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $this->assertCount(
            1,
            $dashboard['stockAlerts']
        );

        $this->assertSame(
            'ITM-006',
            $dashboard['stockAlerts']->first()->item->code
        );

        $this->assertSame(
            0,
            $dashboard['attention']['out_of_stocks']
        );
    }

    public function test_pending_account_queue_only_counts_regular_users(): void
    {
        $admin = $this->createUser('admin');

        $this->createUser('admin', 'pending');
        $this->createUser('superadmin', 'pending');

        $this->createUser('user', 'pending');
        $this->createUser('user', 'pending');

        $this->createUser('user', 'active');
        $this->createUser('user', 'rejected');

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $this->assertSame(
            2,
            $dashboard['attention']['pending_accounts']
        );
    }

    public function test_pending_transaction_statistics_are_correct(): void
    {
        $admin = $this->createUser('admin');

        $borrower = $this->createUser('user');

        Loan::create([
            'loan_number' => 'ADMIN-DASHBOARD-PENDING',
            'user_id' => $borrower->id,
            'loan_date' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'purpose' => 'Pending loan dashboard test',
        ]);

        $approvedLoan = new Loan([
            'loan_number' => 'ADMIN-DASHBOARD-APPROVED',
            'user_id' => $borrower->id,
            'loan_date' => now()->subDays(5)->toDateString(),
            'due_date' => now()->subDay()->toDateString(),
            'purpose' => 'Overdue loan dashboard test',
        ]);

        $approvedLoan->status = 'approved';
        $approvedLoan->approved_by = $admin->id;
        $approvedLoan->approved_at = now()->subDays(5);
        $approvedLoan->save();

        ItemReturn::create([
            'return_number' => 'ADMIN-DASHBOARD-RETURN',
            'loan_id' => $approvedLoan->id,
            'user_id' => $borrower->id,
            'return_date' => now()->toDateString(),
            'notes' => 'Pending return dashboard test',
        ]);

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $this->assertSame(
            1,
            $dashboard['attention']['pending_loans']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['pending_returns']
        );

        $this->assertSame(
            1,
            $dashboard['statistics']['active_loans']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['overdue_loans']
        );
    }

    public function test_admin_does_not_receive_global_audit_data(): void
    {
        $admin = $this->createUser('admin');

        $superadmin = $this->createUser('superadmin');

        ActivityLog::create([
            'actor_id' => $superadmin->id,
            'module' => 'testing',
            'action' => 'private_audit_test',
            'description' => 'Private global audit information',
            'occurred_at' => now(),
        ]);

        $response = $this->actingAs($admin)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertDontSee('Aktivitas terbaru')
            ->assertDontSee('Private global audit information')
            ->assertDontSee('id="superadmin-dashboard"', false);

        $dashboard = $response->viewData('dashboard');

        $this->assertArrayNotHasKey(
            'recentActivities',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'userStatuses',
            $dashboard
        );
    }

    public function test_regular_user_cannot_receive_admin_dashboard(): void
    {
        $user = $this->createUser('user');

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('id="user-dashboard"', false)
            ->assertDontSee('id="admin-dashboard"', false)
            ->assertDontSee('Barang membutuhkan perhatian')
            ->assertDontSee('Antrian persetujuan');

        $dashboard = $response->viewData('dashboard');

        $this->assertIsArray($dashboard);

        $this->assertArrayNotHasKey(
            'stockAlerts',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'warehouseStocks',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'pending_accounts',
            $dashboard['attention']
        );
    }

    public function test_admin_dashboard_service_rejects_regular_user(): void
    {
        $user = $this->createUser('user');

        $this->expectException(HttpException::class);

        app(DashboardService::class)
            ->forAdmin($user);
    }

    public function test_admin_dashboard_service_rejects_inactive_admin(): void
    {
        $admin = $this->createUser(
            'admin',
            'inactive'
        );

        $this->expectException(HttpException::class);

        app(DashboardService::class)
            ->forAdmin($admin);
    }

    public function test_admin_dashboard_handles_no_stock_alerts(): void
    {
        $admin = $this->createUser('admin');

        Stock::query()
            ->where('quantity_available', 0)
            ->update([
                'quantity_total' => 1,
                'quantity_available' => 1,
            ]);

        Stock::query()
            ->update(['minimum_stock' => 0]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tidak ada peringatan stok');

        $dashboard = app(DashboardService::class)
            ->forAdmin($admin);

        $this->assertCount(
            0,
            $dashboard['stockAlerts']
        );
    }

    public function test_opening_admin_dashboard_does_not_modify_data(): void
    {
        $admin = $this->createUser('admin');

        $initialQuantity = Stock::sum(
            'quantity_available'
        );

        $initialLoans = Loan::count();

        $initialReturns = ItemReturn::count();

        $initialActivities = ActivityLog::count();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertEquals(
            $initialQuantity,
            Stock::sum('quantity_available')
        );

        $this->assertSame(
            $initialLoans,
            Loan::count()
        );

        $this->assertSame(
            $initialReturns,
            ItemReturn::count()
        );

        $this->assertSame(
            $initialActivities,
            ActivityLog::count()
        );
    }
}
