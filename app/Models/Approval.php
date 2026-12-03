<?php

namespace App\Models;

use App\Enums\ApprovalDecision;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Approval extends Model
{
    use HasFactory;

    protected $fillable = [
        'account_user_id',
        'loan_id',
        'return_id',
        'actor_id',
        'decision',
        'notes',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => ApprovalDecision::class,
            'decided_at' => 'datetime',
        ];
    }

    public function accountUser(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'account_user_id'
        );
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function itemReturn(): BelongsTo
    {
        return $this->belongsTo(
            ItemReturn::class,
            'return_id'
        );
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'actor_id'
        );
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where(
            'decision',
            ApprovalDecision::Approved->value
        );
    }

    public function scopeRejected(Builder $query): Builder
    {
        return $query->where(
            'decision',
            ApprovalDecision::Rejected->value
        );
    }

    public function targetType(): string
    {
        return match (true) {
            $this->account_user_id !== null => 'account',
            $this->loan_id !== null => 'loan',
            $this->return_id !== null => 'return',
            default => 'unknown',
        };
    }
}
