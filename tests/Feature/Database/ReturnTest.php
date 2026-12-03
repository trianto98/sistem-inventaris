<?php

namespace Tests\Feature\Database;

use App\Enums\LoanStatus;
use App\Enums\ReturnStatus;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\LoanDetail;
use App\Models\ReturnDetail;
use Illuminate\Support\Str;

class ReturnTest extends DatabaseTestCase
{
    private function createLoan(): Loan
    {
        return $this->createUser()->loans()->create([
            'loan_number' => 'TEST-'.Str::uuid(),
            'loan_date' => today()->toDateString(),
            'due_date' => today()->addDays(7)->toDateString(),
            'purpose' => 'Testing pengembalian',
        ]);
    }

    private function createReturn(Loan $loan): ItemReturn
    {
        return $loan->returns()->create([
            'return_number' => 'RET-TEST-'.Str::uuid(),
            'user_id' => $loan->user_id,
            'return_date' => today()->toDateString(),
        ]);
    }

    private function createDetail(
        ItemReturn $return,
        LoanDetail $loanDetail,
        int $quantity
    ): ReturnDetail {
        $detail = $return->details()->make([
            'loan_detail_id' => $loanDetail->id,
            'quantity' => $quantity,
        ]);

        $detail->loan_id = $return->loan_id;

        $detail->save();

        return $detail;
    }

    public function test_loan_supports_multiple_returns(): void
    {
        $loan = $this->createLoan();

        $detail = $loan->details()->create([
            'stock_id' => $this->findStock()->id,
            'quantity' => 5,
        ]);

        $first = $this->createReturn($loan);

        $second = $this->createReturn($loan);

        $this->createDetail($first, $detail, 2);

        $this->createDetail($second, $detail, 3);

        $this->assertSame(
            2,
            $loan->returns()->count()
        );

        $this->assertSame(2, $first->totalQuantity());
        $this->assertSame(3, $second->totalQuantity());

        $this->assertSame(
            ReturnStatus::Pending,
            $first->fresh()->status
        );
    }

    public function test_return_from_wrong_loan_is_rejected(): void
    {
        $loan = $this->createLoan();

        $anotherLoan = $this->createLoan();

        $detail = $anotherLoan->details()->create([
            'stock_id' => $this->findStock()->id,
            'quantity' => 2,
        ]);

        $return = $this->createReturn($loan);

        $this->assertDatabaseError(
            '23503',
            fn () => $this->createDetail(
                $return,
                $detail,
                1
            )
        );
    }

    public function test_negative_return_quantity_is_rejected(): void
    {
        $loan = $this->createLoan();

        $detail = $loan->details()->create([
            'stock_id' => $this->findStock()->id,
            'quantity' => 2,
        ]);

        $return = $this->createReturn($loan);

        $this->assertDatabaseError(
            '23514',
            fn () => $this->createDetail(
                $return,
                $detail,
                -1
            )
        );
    }

    public function test_pending_return_does_not_change_stock(): void
    {
        $stock = $this->findStock();

        $loan = $this->createLoan();

        $detail = $loan->details()->create([
            'stock_id' => $stock->id,
            'quantity' => 3,
        ]);

        $return = $this->createReturn($loan);

        $this->createDetail($return, $detail, 2);

        $this->assertSame(
            0,
            $detail->fresh()->quantity_returned
        );

        $this->assertSame(
            $stock->quantity_available,
            $stock->fresh()->quantity_available
        );
    }

    public function test_can_request_return_calculation(): void
    {
        $loan = $this->createLoan();

        $loan->details()->create([
            'stock_id' => $this->findStock()->id,
            'quantity' => 3,
        ]);

        $this->assertFalse(
            $loan->canRequestReturn()
        );

        $loan->status = LoanStatus::Approved;

        $this->assertTrue(
            $loan->canRequestReturn()
        );

        $loan->status = LoanStatus::Returned;

        $this->assertFalse(
            $loan->canRequestReturn()
        );
    }
}
