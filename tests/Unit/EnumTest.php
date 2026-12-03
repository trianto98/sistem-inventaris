<?php

namespace Tests\Unit;

use App\Enums\ApprovalDecision;
use App\Enums\LoanStatus;
use App\Enums\ReturnStatus;
use App\Enums\StockMovementType;
use PHPUnit\Framework\TestCase;

class EnumTest extends TestCase
{
    public function test_loan_status_has_six_cases(): void
    {
        $this->assertCount(6, LoanStatus::cases());
    }

    public function test_loan_status_has_correct_labels(): void
    {
        $this->assertSame(
            'Disetujui',
            LoanStatus::Approved->label()
        );
    }

    public function test_loan_outstanding_status(): void
    {
        $this->assertTrue(
            LoanStatus::Approved->isOutstanding()
        );

        $this->assertTrue(
            LoanStatus::PartiallyReturned->isOutstanding()
        );

        $this->assertFalse(
            LoanStatus::Pending->isOutstanding()
        );

        $this->assertFalse(
            LoanStatus::Returned->isOutstanding()
        );
    }

    public function test_loan_final_status(): void
    {
        $this->assertTrue(
            LoanStatus::Returned->isFinal()
        );

        $this->assertTrue(
            LoanStatus::Rejected->isFinal()
        );

        $this->assertFalse(
            LoanStatus::Approved->isFinal()
        );
    }

    public function test_return_status_has_four_cases(): void
    {
        $this->assertCount(4, ReturnStatus::cases());
    }

    public function test_return_final_status(): void
    {
        $this->assertTrue(
            ReturnStatus::Approved->isFinal()
        );

        $this->assertFalse(
            ReturnStatus::Pending->isFinal()
        );
    }

    public function test_approval_decision(): void
    {
        $this->assertCount(
            2,
            ApprovalDecision::cases()
        );

        $this->assertSame(
            'Ditolak',
            ApprovalDecision::Rejected->label()
        );
    }

    public function test_stock_movement_type(): void
    {
        $this->assertCount(
            6,
            StockMovementType::cases()
        );

        $this->assertSame(
            'Saldo Awal',
            StockMovementType::Opening->label()
        );
    }
}
