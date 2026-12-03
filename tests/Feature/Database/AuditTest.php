<?php

namespace Tests\Feature\Database;

use App\Enums\ApprovalDecision;
use App\Enums\StockMovementType;
use App\Models\Approval;
use App\Models\Stock;
use App\Models\StockMovement;

class AuditTest extends DatabaseTestCase
{
    public function test_account_approval_relationship(): void
    {
        $admin = $this->createUser('admin');

        $user = $this->createUser('user', 'pending');

        $approval = $user->accountApprovals()->create([
            'actor_id' => $admin->id,
            'decision' => ApprovalDecision::Approved,
            'decided_at' => now(),
        ]);

        $this->assertSame(
            'account',
            $approval->targetType()
        );

        $this->assertSame(
            $admin->id,
            $approval->actor->id
        );

        $this->assertSame(
            $user->id,
            $approval->accountUser->id
        );
    }

    public function test_approval_requires_one_target(): void
    {
        $admin = $this->createUser('admin');

        $this->assertDatabaseError(
            '23514',
            fn () => Approval::create([
                'actor_id' => $admin->id,
                'decision' => ApprovalDecision::Approved,
            ])
        );
    }

    public function test_duplicate_opening_is_rejected(): void
    {
        $stock = $this->findStock();

        $this->assertDatabaseError(
            '23505',
            fn () => $stock->movements()->create([
                'type' => StockMovementType::Opening,
                'total_before' => 0,
                'total_after' => $stock->quantity_total,
                'available_before' => 0,
                'available_after' => $stock->quantity_available,
            ])
        );
    }

    public function test_invalid_movement_direction_is_rejected(): void
    {
        $stock = $this->findStock();

        $this->assertDatabaseError(
            '23514',
            fn () => $stock->movements()->create([
                'type' => StockMovementType::StockIn,
                'total_before' => 10,
                'total_after' => 9,
                'available_before' => 10,
                'available_after' => 9,
            ])
        );
    }

    public function test_opening_balance_count(): void
    {
        $this->assertSame(
            12,
            StockMovement::ofType(
                StockMovementType::Opening
            )->count()
        );
    }

    public function test_every_stock_has_consistent_balance(): void
    {
        $stocks = Stock::with('movements')->get();

        foreach ($stocks as $stock) {
            $this->assertSame(
                $stock->quantity_total,
                $stock->movements->sum('total_delta')
            );

            $this->assertSame(
                $stock->quantity_available,
                $stock->movements->sum('available_delta')
            );

            $this->assertSame(
                1,
                $stock->movements
                    ->where('type', StockMovementType::Opening)
                    ->count()
            );
        }
    }
}
