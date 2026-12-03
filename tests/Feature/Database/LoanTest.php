<?php

namespace Tests\Feature\Database;

use App\Enums\LoanStatus;
use App\Models\Loan;
use Illuminate\Support\Str;

class LoanTest extends DatabaseTestCase
{
    private function createLoan(array $attributes = []): Loan
    {
        $user = $this->createUser();

        return $user->loans()->create(array_merge([
            'loan_number' => 'TEST-'.Str::uuid(),
            'loan_date' => today()->toDateString(),
            'due_date' => today()->addDays(7)->toDateString(),
            'purpose' => 'Testing peminjaman',
        ], $attributes));
    }

    public function test_loan_can_contain_multiple_items(): void
    {
        $loan = $this->createLoan();

        $laptop = $this->findStock();

        $projector = $this->findStock(
            'ITM-008',
            'WH-001'
        );

        $loan->details()->create([
            'stock_id' => $laptop->id,
            'quantity' => 3,
        ]);

        $loan->details()->create([
            'stock_id' => $projector->id,
            'quantity' => 2,
        ]);

        $this->assertSame(2, $loan->details()->count());
        $this->assertSame(5, $loan->totalQuantity());
        $this->assertSame(0, $loan->totalReturned());
        $this->assertSame(5, $loan->totalRemaining());
    }

    public function test_default_loan_status_is_pending(): void
    {
        $loan = $this->createLoan();

        $this->assertSame(
            LoanStatus::Pending,
            $loan->fresh()->status
        );

        $this->assertTrue($loan->isPending());
    }

    public function test_invalid_due_date_is_rejected(): void
    {
        $this->assertDatabaseError(
            '23514',
            fn () => $this->createLoan([
                'due_date' => today()
                    ->subDay()
                    ->toDateString(),
            ])
        );
    }

    public function test_zero_loan_quantity_is_rejected(): void
    {
        $loan = $this->createLoan();

        $stock = $this->findStock();

        $this->assertDatabaseError(
            '23514',
            fn () => $loan->details()->create([
                'stock_id' => $stock->id,
                'quantity' => 0,
            ])
        );
    }

    public function test_duplicate_loan_detail_is_rejected(): void
    {
        $loan = $this->createLoan();

        $stock = $this->findStock();

        $attributes = [
            'stock_id' => $stock->id,
            'quantity' => 2,
        ];

        $loan->details()->create($attributes);

        $this->assertDatabaseError(
            '23505',
            fn () => $loan->details()->create($attributes)
        );
    }

    public function test_over_returned_quantity_is_rejected(): void
    {
        $loan = $this->createLoan();

        $detail = $loan->details()->create([
            'stock_id' => $this->findStock()->id,
            'quantity' => 3,
        ]);

        $this->assertDatabaseError(
            '23514',
            function () use ($detail) {
                $detail->quantity_returned = 4;

                $detail->save();
            }
        );
    }

    public function test_overdue_calculation(): void
    {
        $loan = $this->createLoan([
            'loan_date' => today()
                ->subDays(7)
                ->toDateString(),
            'due_date' => today()
                ->subDay()
                ->toDateString(),
        ]);

        $this->assertFalse($loan->isOverdue());

        $loan->status = LoanStatus::Approved;

        $this->assertTrue($loan->isOverdue());
    }

    public function test_pending_loan_does_not_change_stock(): void
    {
        $stock = $this->findStock();

        $loan = $this->createLoan();

        $loan->details()->create([
            'stock_id' => $stock->id,
            'quantity' => 3,
        ]);

        $this->assertSame(
            $stock->quantity_available,
            $stock->fresh()->quantity_available
        );
    }
}
