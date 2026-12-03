<?php

namespace App\Models;

use App\Enums\StockMovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMovement extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_id',
        'actor_id',
        'loan_detail_id',
        'return_detail_id',
        'type',
        'total_before',
        'total_after',
        'available_before',
        'available_after',
        'notes',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'total_before' => 'integer',
            'total_after' => 'integer',
            'available_before' => 'integer',
            'available_after' => 'integer',
            'occurred_at' => 'datetime',
        ];
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'actor_id'
        );
    }

    public function loanDetail(): BelongsTo
    {
        return $this->belongsTo(LoanDetail::class);
    }

    public function returnDetail(): BelongsTo
    {
        return $this->belongsTo(ReturnDetail::class);
    }

    protected function totalDelta(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->total_after
                - $this->total_before,
        );
    }

    protected function availableDelta(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->available_after
                - $this->available_before,
        );
    }

    public function scopeOfType(
        Builder $query,
        StockMovementType $type
    ): Builder {
        return $query->where('type', $type->value);
    }

    public function scopeIncoming(Builder $query): Builder
    {
        return $query->whereColumn(
            'available_after',
            '>',
            'available_before'
        );
    }

    public function scopeOutgoing(Builder $query): Builder
    {
        return $query->whereColumn(
            'available_after',
            '<',
            'available_before'
        );
    }
}
