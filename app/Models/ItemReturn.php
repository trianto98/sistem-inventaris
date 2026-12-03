<?php

namespace App\Models;

use App\Enums\ReturnStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ItemReturn extends Model
{
    use HasFactory;

    protected $table = 'returns';

    protected $fillable = [
        'return_number',
        'loan_id',
        'user_id',
        'return_date',
        'notes',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReturnStatus::class,
            'return_date' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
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
        return $this->hasMany(
            ReturnDetail::class,
            'return_id'
        );
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where(
            'status',
            ReturnStatus::Pending->value
        );
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where(
            'status',
            ReturnStatus::Approved->value
        );
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where(
            'status',
            ReturnStatus::Rejected->value
        );
    }

    public function isPending(): bool
    {
        return $this->status === ReturnStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === ReturnStatus::Approved;
    }

    public function totalQuantity(): int
    {
        return (int) $this->details()->sum('quantity');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(
            Approval::class,
            'return_id'
        );
    }
}
