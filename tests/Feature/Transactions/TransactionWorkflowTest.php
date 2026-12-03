<?php

namespace Tests\Feature\Transactions;

use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\StockMovement;
use Tests\Feature\Database\DatabaseTestCase;

class TransactionWorkflowTest extends DatabaseTestCase
{
    private function submit($user, array $details): Loan
    {
        $this->actingAs($user)->post(route('loans.store'), ['due_date' => today()->addDays(3)->format('Y-m-d'), 'purpose' => 'Pengujian', 'details' => $details])->assertSessionHasNoErrors();

        return Loan::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    public function test_full_workflow_with_partial_return_and_multiple_items(): void
    {
        $user = $this->createUser();
        $admin = $this->createUser('admin');
        $a = $this->findStock();
        $b = $this->findStock('ITM-002', 'WH-002');
        $loan = $this->submit($user, [['stock_id' => $a->id, 'quantity' => 4], ['stock_id' => $b->id, 'quantity' => 2]]);
        $this->assertSame('pending', $loan->status->value);
        $this->assertSame(10, $a->fresh()->quantity_available);
        $this->actingAs($admin)->patch(route('admin.loans.decision', $loan), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(6, $a->fresh()->quantity_available);
        $this->assertSame(10, $b->fresh()->quantity_available);
        $this->assertSame(10, $a->fresh()->quantity_total);
        $this->patch(route('admin.loans.decision', $loan), ['decision' => 'approved'])->assertStatus(409);
        $d = $loan->details()->where('stock_id', $a->id)->firstOrFail();
        $e = $loan->details()->where('stock_id', $b->id)->firstOrFail();
        foreach ([[2, 0, 'partially_returned', 8, 10], [2, 2, 'returned', 10, 12]] as [$q,$r,$status,$availableA,$availableB]) {
            $this->actingAs($user)->post(route('returns.store', $loan), ['details' => [['loan_detail_id' => $d->id, 'quantity' => $q], ['loan_detail_id' => $e->id, 'quantity' => $r]]])->assertSessionHasNoErrors();
            $entry = ItemReturn::where('loan_id', $loan->id)->latest('id')->firstOrFail();
            $this->actingAs($admin)->patch(route('admin.returns.decision', $entry), ['decision' => 'approved'])->assertSessionHasNoErrors();
            $this->assertSame($status, $loan->fresh()->status->value);
            $this->assertSame($availableA, $a->fresh()->quantity_available);
            $this->assertSame($availableB, $b->fresh()->quantity_available);
            $this->patch(route('admin.returns.decision', $entry), ['decision' => 'approved'])->assertStatus(409);
        }
        $this->assertDatabaseHas('stock_movements', ['stock_id' => $a->id, 'type' => 'loan', 'available_after' => 6]);
        $this->assertDatabaseHas('stock_movements', ['stock_id' => $a->id, 'type' => 'return', 'available_after' => 10]);
        $this->assertDatabaseHas('approvals', ['loan_id' => $loan->id, 'decision' => 'approved']);
    }

    public function test_access_and_pages(): void
    {
        $user = $this->createUser();
        $other = $this->createUser();
        $admin = $this->createUser('admin');
        $this->get(route('loans.index'))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('loans.create'))->assertOk();
        $loan = $this->submit($user, [['stock_id' => $this->findStock()->id, 'quantity' => 1]]);
        $this->get(route('loans.show', $loan))->assertOk();
        $this->get(route('loans.index'))->assertOk();
        $this->patch(route('admin.loans.decision', $loan), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($other)->get(route('loans.show', $loan))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.transactions.index'))->assertOk();
        $this->get(route('admin.loans.show', $loan))->assertOk();
        $this->get(route('loans.create'))->assertForbidden();
    }

    public function test_insufficient_stock_rolls_back_approval(): void
    {
        $user = $this->createUser();
        $admin = $this->createUser('admin');
        $a = $this->findStock();
        $b = $this->findStock('ITM-002', 'WH-002');
        $loan = $this->submit($user, [['stock_id' => $a->id, 'quantity' => 4], ['stock_id' => $b->id, 'quantity' => 2]]);
        $b->update(['quantity_available' => 1]);
        $before = StockMovement::count();
        $this->actingAs($admin)->patch(route('admin.loans.decision', $loan), ['decision' => 'approved'])->assertSessionHasErrors('transaction');
        $this->assertSame(10, $a->fresh()->quantity_available);
        $this->assertSame('pending', $loan->fresh()->status->value);
        $this->assertSame($before, StockMovement::count());
    }

    public function test_rejection_and_cancellation_preserve_stock(): void
    {
        $user = $this->createUser();
        $admin = $this->createUser('admin');
        $stock = $this->findStock();
        $loan = $this->submit($user, [['stock_id' => $stock->id, 'quantity' => 2]]);
        $this->actingAs($admin)->patch(route('admin.loans.decision', $loan), ['decision' => 'rejected'])->assertSessionHasErrors('notes');
        $this->patch(route('admin.loans.decision', $loan), ['decision' => 'rejected', 'notes' => 'Tidak tersedia'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $loan->fresh()->status->value);
        $next = $this->submit($user, [['stock_id' => $stock->id, 'quantity' => 2]]);
        $this->patch(route('loans.cancel', $next))->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $next->fresh()->status->value);
        $this->assertSame(10, $stock->fresh()->quantity_available);
    }

    public function test_over_return_and_duplicate_pending_return_are_rejected(): void
    {
        $user = $this->createUser();
        $admin = $this->createUser('admin');
        $stock = $this->findStock();
        $loan = $this->submit($user, [['stock_id' => $stock->id, 'quantity' => 2]]);
        $this->actingAs($admin)->patch(route('admin.loans.decision', $loan), ['decision' => 'approved'])->assertSessionHasNoErrors();
        $detail = $loan->details()->firstOrFail();
        $this->actingAs($user)->post(route('returns.store', $loan), ['details' => [['loan_detail_id' => $detail->id, 'quantity' => 3]]])->assertSessionHasErrors('transaction');
        $this->assertSame(0, ItemReturn::count());
        $payload = ['details' => [['loan_detail_id' => $detail->id, 'quantity' => 1]]];
        $this->post(route('returns.store', $loan), $payload)->assertSessionHasNoErrors();
        $this->post(route('returns.store', $loan), $payload)->assertSessionHasErrors('transaction');
        $this->assertSame(8, $stock->fresh()->quantity_available);
    }

    public function test_low_stock_notification_only_on_threshold_crossing(): void
    {
        $admin = $this->createUser('admin');
        $stock = $this->findStock();
        $this->actingAs($admin)->post(route('admin.master-data.stocks.mutate', $stock), ['type' => 'stock_out', 'quantity' => 7, 'notes' => 'Test'])->assertSessionHasNoErrors();
        $this->assertSame(1, $admin->notifications()->where('type', 'stock.low')->count());
        $this->post(route('admin.master-data.stocks.mutate',$stock),['type' => 'stock_out', 'quantity' => 1, 'notes' => 'Test'])->assertSessionHasNoErrors();
        $this->assertSame(1,$admin->notifications()->where('type','stock.low')->count());
    }
}
