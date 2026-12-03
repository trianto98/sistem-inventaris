<?php

namespace App\Models;

use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    use HasFactory;

    protected $fillable = [
        'loan_number',
        'user_id',
        'loan_date',
        'due_date',
        'purpose',
        'notes',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => LoanStatus::class,
            'loan_date' => 'date',
            'due_date' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'approved_by'
        );
    }

    public function rejecter(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'rejected_by'
        );
    }

    public function details(): HasMany
    {
        return $this->hasMany(LoanDetail::class);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where(
            'status',
            LoanStatus::Pending->value
        );
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where(
            'status',
            LoanStatus::Approved->value
        );
    }

    public function scopeOutstanding(Builder $query): Builder
    {
        return $query->whereIn('status', [
            LoanStatus::Approved->value,
            LoanStatus::PartiallyReturned->value,
        ]);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->outstanding()
            ->where('due_date', '<', today()->toDateString());
    }

    public function isOverdue(): bool
    {
        return $this->status->isOutstanding()
            && $this->due_date->lt(today());
    }

    public function isPending(): bool
    {
        return $this->status === LoanStatus::Pending;
    }

    public function totalQuantity(): int
    {
        return (int) $this->details()->sum('quantity');
    }

    public function totalReturned(): int
    {
        return (int) $this->details()->sum('quantity_returned');
    }

    public function totalRemaining(): int
    {
        return $this->totalQuantity()
            - $this->totalReturned();
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ItemReturn::class);
    }

    public function canRequestReturn(): bool
    {
        return $this->status->isOutstanding()
            && $this->totalRemaining() > 0;
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }
}
