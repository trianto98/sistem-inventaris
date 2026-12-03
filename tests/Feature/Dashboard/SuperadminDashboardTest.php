<?php

namespace Tests\Feature\Dashboard;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\Stock;
use App\Models\Warehouse;
use App\Services\DashboardService;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Database\DatabaseTestCase;

class SuperadminDashboardTest extends DatabaseTestCase
{
    public function test_superadmin_can_view_dashboard_statistics(): void
    {
        $user = $this->createUser('superadmin');

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('id="superadmin-dashboard"', false)
            ->assertSee('Ringkasan Inventaris')
            ->assertSee('Jenis barang aktif')
            ->assertSee('Kuantitas tersedia');
    }

    public function test_statistics_match_seeded_inventory(): void
    {
        $user = $this->createUser('superadmin');

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $statistics = $dashboard['statistics'];

        $this->assertSame(10, $statistics['active_items']);
        $this->assertSame(154, $statistics['available_quantity']);
        $this->assertSame(3, $statistics['active_warehouses']);
        $this->assertSame(0, $statistics['active_loans']);
    }

    public function test_warehouse_quantities_are_correct(): void
    {
        $user = $this->createUser('superadmin');

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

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

    public function test_account_statistics_are_correct(): void
    {
        $superadmin = $this->createUser('superadmin');

        $this->createUser('admin', 'active');
        $this->createUser('user', 'active');
        $this->createUser('user', 'pending');
        $this->createUser('user', 'rejected');
        $this->createUser('user', 'inactive');

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($superadmin);

        $this->assertSame(
            3,
            $dashboard['statistics']['active_users']
        );

        $this->assertSame(
            1,
            $dashboard['statistics']['pending_accounts']
        );

        $this->assertSame([
            'active' => 3,
            'pending' => 1,
            'rejected' => 1,
            'inactive' => 1,
            'other' => 0,
        ], $dashboard['userStatuses']);
    }

    public function test_pending_administrators_are_not_registration_requests(): void
    {
        $superadmin = $this->createUser('superadmin');

        $this->createUser('admin', 'pending');
        $this->createUser('user', 'pending');

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($superadmin);

        $this->assertSame(
            1,
            $dashboard['statistics']['pending_accounts']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['pending_accounts']
        );

        $this->assertSame(
            2,
            $dashboard['userStatuses']['pending']
        );
    }

    public function test_low_stock_and_out_of_stock_are_separated(): void
    {
        $user = $this->createUser('superadmin');

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $this->assertSame(
            1,
            $dashboard['attention']['low_stocks']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['out_of_stocks']
        );
    }

    public function test_inactive_items_are_excluded_from_operational_stock(): void
    {
        $user = $this->createUser('superadmin');

        $item = Item::where('code', 'ITM-001')
            ->firstOrFail();

        $item->update(['is_active' => false]);

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $this->assertSame(
            9,
            $dashboard['statistics']['active_items']
        );

        $this->assertSame(
            129,
            $dashboard['statistics']['available_quantity']
        );

        $this->assertSame(
            129,
            (int) $dashboard['warehouseStocks']
                ->sum('available_quantity')
        );
    }

    public function test_inactive_warehouses_are_excluded_from_operational_stock(): void
    {
        $user = $this->createUser('superadmin');

        Warehouse::where('code', 'WH-002')
            ->update(['is_active' => false]);

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $this->assertSame(
            2,
            $dashboard['statistics']['active_warehouses']
        );

        $this->assertSame(
            67,
            $dashboard['statistics']['available_quantity']
        );

        $this->assertSame(
            2,
            $dashboard['warehouseStocks']->count()
        );

        $this->assertFalse(
            $dashboard['warehouseStocks']
                ->contains('code', 'WH-002')
        );
    }

    public function test_inactive_categories_are_excluded_from_operational_stock(): void
    {
        $user = $this->createUser('superadmin');

        Category::where('code', 'CAT-001')
            ->update(['is_active' => false]);

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $this->assertSame(
            8,
            $dashboard['statistics']['active_items']
        );

        $this->assertSame(
            117,
            $dashboard['statistics']['available_quantity']
        );

        $this->assertSame(
            117,
            (int) $dashboard['warehouseStocks']
                ->sum('available_quantity')
        );
    }

    public function test_outstanding_and_overdue_loan_statistics(): void
    {
        $superadmin = $this->createUser('superadmin');

        $borrower = $this->createUser();

        $statuses = [
            ['approved', now()->subDay()],
            ['partially_returned', now()->addDay()],
            ['pending', now()->addDay()],
            ['returned', now()->subDay()],
        ];

        foreach ($statuses as $index => [$status, $dueDate]) {
            $loan = new Loan([
                'loan_number' => 'TEST-DASHBOARD-'.$index,
                'user_id' => $borrower->id,
                'loan_date' => now()->subDays(3)->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'purpose' => 'Dashboard statistics testing',
            ]);

            $loan->status = $status;

            $loan->save();
        }

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($superadmin);

        $this->assertSame(
            2,
            $dashboard['statistics']['active_loans']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['overdue_loans']
        );

        $this->assertSame(
            1,
            $dashboard['attention']['pending_loans']
        );
    }

    public function test_recent_activities_are_limited_and_ordered(): void
    {
        $user = $this->createUser('superadmin');

        $baseTime = now()->subMinutes(20);

        for ($i = 1; $i <= 12; $i++) {
            ActivityLog::create([
                'actor_id' => $user->id,
                'module' => 'testing',
                'action' => 'dashboard_test_'.$i,
                'description' => 'Dashboard test activity',
                'occurred_at' => $baseTime->copy()
                    ->addMinutes($i),
            ]);
        }

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $activities = $dashboard['recentActivities'];

        $this->assertCount(8, $activities);

        $this->assertSame(
            'dashboard_test_12',
            $activities->first()->action
        );

        $this->assertSame(
            'dashboard_test_5',
            $activities->last()->action
        );
    }

    public function test_regular_user_cannot_receive_superadmin_statistics(): void
    {
        $user = $this->createUser('user');

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('id="user-dashboard"', false)
            ->assertDontSee('id="superadmin-dashboard"', false)
            ->assertDontSee('Aktivitas terbaru')
            ->assertDontSee('Kuantitas tersedia per gudang');

        $dashboard = $response->viewData('dashboard');

        $this->assertIsArray($dashboard);

        $this->assertArrayNotHasKey(
            'recentActivities',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'userStatuses',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'active_users',
            $dashboard['statistics']
        );
    }

    public function test_admin_does_not_receive_superadmin_statistics(): void
    {
        $user = $this->createUser('admin');

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('id="admin-dashboard"', false)
            ->assertDontSee('id="superadmin-dashboard"', false)
            ->assertDontSee('Aktivitas terbaru')
            ->assertDontSee('Status akun pengguna');

        $dashboard = $response->viewData('dashboard');

        $this->assertIsArray($dashboard);

        $this->assertArrayNotHasKey(
            'recentActivities',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'userStatuses',
            $dashboard
        );

        $this->assertArrayNotHasKey(
            'active_users',
            $dashboard['statistics']
        );
    }

    public function test_dashboard_service_rejects_regular_user(): void
    {
        $user = $this->createUser('user');

        $this->expectException(
            HttpException::class
        );

        app(DashboardService::class)->forSuperadmin($user);
    }

    public function test_dashboard_handles_no_active_warehouses(): void
    {
        $user = $this->createUser('superadmin');

        Warehouse::query()
            ->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada gudang aktif');

        $dashboard = app(DashboardService::class)
            ->forSuperadmin($user);

        $this->assertSame(
            0,
            $dashboard['statistics']['available_quantity']
        );

        $this->assertCount(
            0,
            $dashboard['warehouseStocks']
        );
    }

    public function test_opening_dashboard_does_not_change_inventory(): void
    {
        $user = $this->createUser('superadmin');

        $initialQuantity = Stock::sum(
            'quantity_available'
        );

        $initialLoans = Loan::count();

        $initialActivities = ActivityLog::count();

        $this->actingAs($user)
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
            $initialActivities,
            ActivityLog::count()
        );
    }
}
