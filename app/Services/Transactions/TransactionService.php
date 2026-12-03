<?php

namespace App\Services\Transactions;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\Category;
use App\Models\Item;
use App\Models\ItemReturn;
use App\Models\Loan;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Notifications\SystemNotification;
use App\Services\MasterData\LowStockAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionService
{
    private function actor(User $actor, bool $admin): User
    {
        $actor = User::lockForUpdate()->findOrFail($actor->id);
        abort_unless($actor->isActive() && ($admin ? ($actor->isAdmin() || $actor->isSuperadmin()) : $actor->isUser()), 403);

        return $actor;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['transaction' => $message]);
    }

    private function stock(int $id, bool $active): Stock
    {
        $reference = Stock::findOrFail($id);
        $item = Item::lockForUpdate()->findOrFail($reference->item_id);
        $category = Category::lockForUpdate()->findOrFail($item->category_id);
        $warehouse = Warehouse::lockForUpdate()->findOrFail($reference->warehouse_id);
        $stock = Stock::lockForUpdate()->findOrFail($id);
        if ($active && (! $item->is_active || ! $category->is_active || ! $warehouse->is_active)) {
            $this->fail('Barang, kategori dan gudang harus aktif.');
        }

        return $stock;
    }

    private function log(User $actor, $subject, string $action, ?string $before): void
    {
        ActivityLog::create(['actor_id' => $actor->id, 'module' => 'transactions', 'action' => $action, 'description' => 'Transaksi inventaris: '.$action, 'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->id, 'old_values' => $before === null ? null : ['status' => $before], 'new_values' => ['status' => $subject->status->value], 'ip_address' => request()->ip(), 'user_agent' => request()->userAgent(), 'occurred_at' => now()]);
    }

    private function notifyAdmins($subject, string $event, string $title, string $kind): void
    {
        User::where('status', 'active')->whereHas('role', fn ($q) => $q->whereIn('name', ['admin', 'superadmin']))->each(fn (User $u) => $u->notify(new SystemNotification($event, $title, 'Pengajuan baru menunggu persetujuan.', $kind, $subject->id)));
    }

    private function movement(User $actor, Stock $stock, int $before, string $type, int $detailId): void
    {
        StockMovement::create(['stock_id' => $stock->id, 'actor_id' => $actor->id, 'type' => $type, 'loan_detail_id' => $type === 'loan' ? $detailId : null, 'return_detail_id' => $type === 'return' ? $detailId : null, 'total_before' => $stock->quantity_total, 'total_after' => $stock->quantity_total, 'available_before' => $before, 'available_after' => $stock->quantity_available, 'notes' => 'Persetujuan transaksi', 'occurred_at' => now()]);
    }

    public function requestLoan(User $actor, array $data): Loan
    {
        return DB::transaction(function () use ($actor, $data) {
            $actor = $this->actor($actor, false);
            $rows = collect($data['details'])->sortBy('stock_id');
            if ($rows->isEmpty() || $rows->pluck('stock_id')->map(fn ($id) => (int) $id)->duplicates()->isNotEmpty()) {
                $this->fail('Detail peminjaman tidak valid atau duplikat.');
            }
            foreach ($rows as $row) {
                $stock = $this->stock((int) $row['stock_id'], true);
                if ((int) $row['quantity'] < 1 || (int) $row['quantity'] > $stock->quantity_available) {
                    $this->fail('Kuantitas melebihi stok tersedia.');
                }
            }
            $loan = Loan::create(['loan_number' => 'LON-'.now()->format('Ymd').'-'.Str::upper(Str::random(16)), 'user_id' => $actor->id, 'loan_date' => today(), 'due_date' => $data['due_date'], 'purpose' => $data['purpose'], 'notes' => $data['notes'] ?? null]);
            foreach ($rows as $row) {
                $loan->details()->create(['stock_id' => $row['stock_id'], 'quantity' => $row['quantity']]);
            }
            $loan->refresh();
            $this->log($actor, $loan, 'loan_requested', null);
            $this->notifyAdmins($loan, 'loan.requested', 'Pengajuan peminjaman', 'loan');

            return $loan;
        }, 3);
    }

    public function decideLoan(User $actor, Loan $loan, string $decision, ?string $notes): void
    {
        DB::transaction(function () use ($actor, $loan, $decision, $notes) {
            $actor = $this->actor($actor, true);
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            abort_unless($loan->status->value === 'pending', 409);
            if ($decision === 'approved') {
                if (! $loan->user->isActive() || ! $loan->user->isUser()) {
                    $this->fail('Peminjam tidak aktif.');
                }
                if ($loan->due_date->lt(today())) {
                    $this->fail('Tanggal jatuh tempo sudah lewat.');
                }
                foreach ($loan->details()->orderBy('stock_id')->get() as $detail) {
                    $stock = $this->stock($detail->stock_id, true);
                    $before = $stock->quantity_available;
                    if ($detail->quantity > $before) {
                        $this->fail('Stok tidak mencukupi.');
                    }
                    $stock->quantity_available = $before - $detail->quantity;
                    $stock->save();
                    $this->movement($actor, $stock, $before, 'loan', $detail->id);
                    app(LowStockAlert::class)->check($stock, $before, $stock->minimum_stock);
                }
            }
            $this->decide($actor, $loan, $decision, $notes, 'loan');
        }, 3);
    }

    public function requestReturn(User $actor, Loan $loan, array $data): ItemReturn
    {
        return DB::transaction(function () use ($actor, $loan, $data) {
            $actor = $this->actor($actor, false);
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            abort_unless((int) $loan->user_id === (int) $actor->id, 403);
            if (! in_array($loan->status->value, ['approved', 'partially_returned'], true)) {
                $this->fail('Peminjaman tidak dapat dikembalikan.');
            }
            if ($loan->returns()->where('status', 'pending')->exists()) {
                $this->fail('Masih ada pengembalian pending.');
            }
            $rows = collect($data['details'])->filter(fn ($row) => (int) $row['quantity'] > 0);
            if ($rows->isEmpty() || $rows->pluck('loan_detail_id')->map(fn ($id) => (int) $id)->duplicates()->isNotEmpty()) {
                $this->fail('Detail pengembalian kosong atau duplikat.');
            }
            $return = ItemReturn::create(['return_number' => 'RET-'.now()->format('Ymd').'-'.Str::upper(Str::random(16)), 'loan_id' => $loan->id, 'user_id' => $actor->id, 'return_date' => today(), 'notes' => $data['notes'] ?? null]);
            foreach ($rows as $row) {
                $detail = $loan->details()->whereKey($row['loan_detail_id'])->firstOrFail();
                if ((int) $row['quantity'] > $detail->quantity - $detail->quantity_returned) {
                    $this->fail('Kuantitas melebihi sisa pinjaman.');
                }
                $return->details()->make(['loan_detail_id' => $detail->id, 'quantity' => $row['quantity']])->forceFill(['loan_id' => $loan->id])->save();
            }
            $return->refresh();
            $this->log($actor, $return, 'return_requested', null);
            $this->notifyAdmins($return, 'return.requested', 'Pengajuan pengembalian', 'return');

            return $return;
        }, 3);
    }

    public function decideReturn(User $actor, ItemReturn $return, string $decision, ?string $notes): void
    {
        DB::transaction(function () use ($actor, $return, $decision, $notes) {
            $actor = $this->actor($actor, true);
            $loan = Loan::lockForUpdate()->findOrFail($return->loan_id);
            $return = ItemReturn::lockForUpdate()->findOrFail($return->id);
            abort_unless($return->status->value === 'pending', 409);
            if ($decision === 'approved') {
                if (! in_array($loan->status->value, ['approved', 'partially_returned'], true) || (int) $return->user_id !== (int) $loan->user_id) {
                    $this->fail('Peminjaman tidak valid.');
                }
                $rows = $return->details()->with('loanDetail')->get()->sortBy(fn ($r) => $r->loanDetail->stock_id);
                foreach ($rows as $row) {
                    $detail = $loan->details()->lockForUpdate()->findOrFail($row->loan_detail_id);
                    if ($row->quantity > $detail->quantity - $detail->quantity_returned) {
                        $this->fail('Kuantitas melebihi sisa pinjaman.');
                    }
                    $stock = $this->stock($detail->stock_id, false);
                    $before = $stock->quantity_available;
                    if ($before + $row->quantity > $stock->quantity_total) {
                        $this->fail('Saldo pengembalian tidak valid.');
                    }
                    $stock->quantity_available = $before + $row->quantity;
                    $stock->save();
                    $detail->quantity_returned += $row->quantity;
                    $detail->save();
                    $this->movement($actor, $stock, $before, 'return', $row->id);
                }
                $before = $loan->status->value;
                $complete = ! $loan->details()->whereColumn('quantity_returned', '<', 'quantity')->exists();
                $loan->status = $complete ? 'returned' : 'partially_returned';
                $loan->completed_at = $complete ? now() : null;
                $loan->save();
                $this->log($actor, $loan, 'loan_return_progress', $before);
            }
            $this->decide($actor, $return, $decision, $notes, 'return');
        }, 3);
    }

    private function decide(User $actor, $subject, string $decision, ?string $notes, string $kind): void
    {
        abort_unless(in_array($decision, ['approved', 'rejected'], true), 422);
        if ($decision === 'rejected' && trim($notes ?? '') === '') {
            $this->fail('Alasan penolakan wajib diisi.');
        }
        $subject->status = $decision;
        if ($decision === 'approved') {
            $subject->approved_by = $actor->id;
            $subject->approved_at = now();
        } else {
            $subject->rejected_by = $actor->id;
            $subject->rejected_at = now();
            $subject->rejection_reason = $notes;
        }
        $subject->save();
        Approval::create([$kind.'_id' => $subject->id, 'actor_id' => $actor->id, 'decision' => $decision, 'notes' => $notes, 'decided_at' => now()]);
        $this->log($actor, $subject, $kind.'_'.$decision, 'pending');
        $subject->user->notify(new SystemNotification($kind.'.'.$decision, 'Keputusan transaksi', $decision === 'approved' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak: '.$notes, $kind, $subject->id));
    }

    public function cancel(User $actor, Loan|ItemReturn $subject): void
    {
        DB::transaction(function () use ($actor, $subject) {
            $actor = $this->actor($actor, false);
            if ($subject instanceof ItemReturn) {
                Loan::lockForUpdate()->findOrFail($subject->loan_id);
            }
            $subject = $subject->newQuery()->lockForUpdate()->findOrFail($subject->id);
            abort_unless((int) $subject->user_id === (int) $actor->id,403);
            abort_unless($subject->status->value === 'pending',409);
            $subject->status = 'cancelled';
            $subject->cancelled_at = now();
            $subject->save();
            $this->log($actor,$subject,'transaction_cancelled','pending');
        }, 3);
    }
}
