<?php

namespace Tests\Feature\Dashboard;

use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DashboardService;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Database\DatabaseTestCase;

class UserDashboardTest extends DatabaseTestCase
{
    protected function dashboardFor(User $user): array
    {
        return app(DashboardService::class)
            ->forUser($user);
    }

    protected function createDashboardLoan(
        User $user,
        string $status = 'pending',
        int $dueDays = 3,
        ?string $loanNumber = null
    ): Loan {
        $loan = new Loan([
            'loan_number' => $loanNumber
                ?? 'TEST-'.Str::uuid(),

            'user_id' => $user->id,

            'loan_date' => today()
                ->subDays(max(7, -$dueDays))
                ->toDateString(),

            'due_date' => today()
                ->addDays($dueDays)
                ->toDateString(),

            'purpose' => 'Dashboard test loan',
        ]);

        $loan->status = $status;

        $loan->save();

        return $loan;
    }

    protected function createDashboardReturn(
        User $user,
        Loan $loan,
        string $status = 'pending'
    ): ItemReturn {
        $itemReturn = new ItemReturn([
            'return_number' => 'TEST-'.Str::uuid(),
            'loan_id' => $loan->id,
            'user_id' => $user->id,
            'return_date' => today()->toDateString(),
            'notes' => 'Dashboard test return',
        ]);

        $itemReturn->status = $status;

        $itemReturn->save();

        return $itemReturn;
    }

    public function test_user_can_view_personal_dashboard(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewIs('dashboard.index')
            ->assertSee('Dashboard User')
            ->assertSee('id="user-dashboard"', false)
            ->assertSee('Ringkasan Peminjaman Saya')
            ->assertSee('Peminjaman aktif saya')
            ->assertSee('Riwayat peminjaman saya');
    }

    public function test_statistics_match_seeded_inventory(): void
    {
        $user = $this->createUser();

        $dashboard = $this->dashboardFor($user);

        $this->assertSame([
            'available_items' => 9,
            'active_loans' => 0,
            'pending_loans' => 0,
            'completed_loans' => 0,
        ], $dashboard['statistics']);

        $this->assertSame([
            'overdue_loans' => 0,
            'due_soon_loans' => 0,
            'pending_returns' => 0,
        ], $dashboard['attention']);
    }

    public function test_available_items_are_unique_and_aggregated(): void
    {
        $user = $this->createUser();

        $dashboard = $this->dashboardFor($user);

        $items = $dashboard['availableItems'];

        $this->assertCount(6, $items);

        $this->assertCount(
            6,
            $items->pluck('id')->unique()
        );

        $laptop = $items->firstWhere(
            'code',
            'ITM-001'
        );

        $this->assertNotNull($laptop);

        $this->assertSame(
            25,
            (int) $laptop->available_quantity
        );

        $this->assertFalse(
            $items->contains('code', 'ITM-009')
        );
    }

    public function test_inactive_items_are_excluded(): void
    {
        $user = $this->createUser();

        Item::where('code', 'ITM-001')
            ->update(['is_active' => false]);

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            8,
            $dashboard['statistics']['available_items']
        );

        $this->assertFalse(
            $dashboard['availableItems']
                ->contains('code', 'ITM-001')
        );
    }

    public function test_inactive_categories_are_excluded(): void
    {
        $user = $this->createUser();

        Category::where('code', 'CAT-001')
            ->update(['is_active' => false]);

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            7,
            $dashboard['statistics']['available_items']
        );

        $this->assertFalse(
            $dashboard['availableItems']
                ->contains('code', 'ITM-001')
        );

        $this->assertFalse(
            $dashboard['availableItems']
                ->contains('code', 'ITM-002')
        );
    }

    public function test_inactive_warehouse_stock_is_excluded(): void
    {
        $user = $this->createUser();

        Warehouse::where('code', 'WH-002')
            ->update(['is_active' => false]);

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            6,
            $dashboard['statistics']['available_items']
        );

        $laptop = $dashboard['availableItems']
            ->firstWhere('code', 'ITM-001');

        $this->assertNotNull($laptop);

        $this->assertSame(
            10,
            (int) $laptop->available_quantity
        );
    }

    public function test_personal_loan_status_statistics_are_correct(): void
    {
        $user = $this->createUser();

        foreach ([
            'pending',
            'approved',
            'partially_returned',
            'returned',
            'rejected',
            'cancelled',
        ] as $status) {
            $this->createDashboardLoan(
                $user,
                $status
            );
        }

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            2,
            $dashboard['statistics']['active_loans']
        );

        $this->assertSame(
            1,
            $dashboard['statistics']['pending_loans']
        );

        $this->assertSame(
            1,
            $dashboard['statistics']['completed_loans']
        );

        $this->assertCount(
            2,
            $dashboard['activeLoans']
        );
    }

    public function test_overdue_and_due_soon_statistics_are_separate(): void
    {
        $this->freezeTime();

        try {
            $user = $this->createUser();

            $this->createDashboardLoan($user, 'approved', -1);
            $this->createDashboardLoan($user, 'approved', 0);
            $this->createDashboardLoan($user, 'approved', 3);
            $this->createDashboardLoan($user, 'approved', 4);

            $this->createDashboardLoan($user, 'partially_returned', 2);

            $this->createDashboardLoan($user, 'pending', -1);
            $this->createDashboardLoan($user, 'returned', -1);

            $dashboard = $this->dashboardFor($user);

            $this->assertSame(
                1,
                $dashboard['attention']['overdue_loans']
            );

            $this->assertSame(
                3,
                $dashboard['attention']['due_soon_loans']
            );

            $this->assertSame(
                5,
                $dashboard['statistics']['active_loans']
            );
        } finally {
            $this->travelBack();
        }
    }

    public function test_loan_statistics_are_isolated_by_user(): void
    {
        $user = $this->createUser();
        $otherUser = $this->createUser();

        $this->createDashboardLoan($user, 'approved');

        $this->createDashboardLoan(
            $otherUser,
            'approved',
            -1
        );

        $this->createDashboardLoan($otherUser, 'pending');
        $this->createDashboardLoan($otherUser, 'returned');

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            1,
            $dashboard['statistics']['active_loans']
        );

        $this->assertSame(
            0,
            $dashboard['statistics']['pending_loans']
        );

        $this->assertSame(
            0,
            $dashboard['statistics']['completed_loans']
        );

        $this->assertSame(
            0,
            $dashboard['attention']['overdue_loans']
        );
    }

    public function test_other_user_loans_are_not_exposed(): void
    {
        $user = $this->createUser();
        $otherUser = $this->createUser();

        $ownLoan = $this->createDashboardLoan(
            $user,
            'approved',
            3,
            'OWN-PRIVATE-LOAN'
        );

        $otherLoan = $this->createDashboardLoan(
            $otherUser,
            'approved',
            3,
            'OTHER-PRIVATE-LOAN'
        );

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertSee($ownLoan->loan_number)
            ->assertDontSee($otherLoan->loan_number);

        $dashboard = $response->viewData('dashboard');

        $this->assertSame(
            [$ownLoan->id],
            $dashboard['activeLoans']->modelKeys()
        );

        $this->assertSame(
            [$ownLoan->id],
            $dashboard['recentLoans']->modelKeys()
        );
    }

    public function test_pending_returns_are_isolated_by_user(): void
    {
        $user = $this->createUser();
        $otherUser = $this->createUser();

        $ownLoan = $this->createDashboardLoan(
            $user,
            'approved'
        );

        $otherLoan = $this->createDashboardLoan(
            $otherUser,
            'approved'
        );

        $this->createDashboardReturn(
            $user,
            $ownLoan
        );

        $this->createDashboardReturn(
            $user,
            $ownLoan,
            'approved'
        );

        $this->createDashboardReturn(
            $otherUser,
            $otherLoan
        );

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            1,
            $dashboard['attention']['pending_returns']
        );
    }

    public function test_dashboard_excludes_administrative_data(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->get(route('dashboard'));

        $response->assertOk()
            ->assertDontSee('Aktivitas terbaru')
            ->assertDontSee('Status akun pengguna')
            ->assertDontSee('Persetujuan Akun')
            ->assertDontSee('Antrian persetujuan');

        $dashboard = $response->viewData('dashboard');

        $this->assertSame([
            'statistics',
            'attention',
            'activeLoans',
            'availableItems',
            'recentLoans',
        ], array_keys($dashboard));

        foreach ([
            'userStatuses',
            'recentActivities',
            'warehouseStocks',
            'stockAlerts',
        ] as $key) {
            $this->assertArrayNotHasKey(
                $key,
                $dashboard
            );
        }
    }

    public function test_personal_loan_lists_are_limited_and_ordered(): void
    {
        $user = $this->createUser();

        $loans = collect();

        for ($i = 1; $i <= 8; $i++) {
            $loans->push(
                $this->createDashboardLoan(
                    $user,
                    'approved',
                    $i
                )
            );
        }

        $dashboard = $this->dashboardFor($user);

        $this->assertCount(
            5,
            $dashboard['activeLoans']
        );

        $this->assertCount(
            5,
            $dashboard['recentLoans']
        );

        $this->assertSame(
            $loans->first()->id,
            $dashboard['activeLoans']->first()->id
        );

        $this->assertSame(
            $loans->last()->id,
            $dashboard['recentLoans']->first()->id
        );

        $this->assertSame(
            8,
            $dashboard['statistics']['active_loans']
        );
    }

    public function test_user_dashboard_service_rejects_admin(): void
    {
        $admin = $this->createUser('admin');

        $this->expectException(HttpException::class);

        $this->dashboardFor($admin);
    }

    public function test_user_dashboard_service_rejects_inactive_user(): void
    {
        $user = $this->createUser(
            'user',
            'inactive'
        );

        $this->expectException(HttpException::class);

        $this->dashboardFor($user);
    }

    public function test_dashboard_handles_empty_inventory_and_loans(): void
    {
        $user = $this->createUser();

        Warehouse::query()
            ->update(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada barang tersedia')
            ->assertSee('Belum ada peminjaman aktif')
            ->assertSee('Belum ada riwayat peminjaman');

        $dashboard = $this->dashboardFor($user);

        $this->assertSame(
            0,
            $dashboard['statistics']['available_items']
        );

        $this->assertCount(
            0,
            $dashboard['availableItems']
        );
    }

    public function test_opening_user_dashboard_does_not_modify_data(): void
    {
        $user = $this->createUser();

        $initialStock = Stock::sum('quantity_available');
        $initialLoans = Loan::count();
        $initialReturns = ItemReturn::count();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertEquals(
            $initialStock,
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
    }
}
