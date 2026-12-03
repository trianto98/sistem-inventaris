<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stock extends Model
{
    use HasFactory;

    protected $fillable = [
        'item_id',
        'warehouse_id',
        'quantity_total',
        'quantity_available',
        'minimum_stock',
    ];

    protected function casts(): array
    {
        return [
            'quantity_total' => 'integer',
            'quantity_available' => 'integer',
            'minimum_stock' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    protected function quantityAllocated(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->quantity_total
                - $this->quantity_available,
        );
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('quantity_available', '>', 0);
    }

    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereColumn(
            'quantity_available',
            '<=',
            'minimum_stock'
        );
    }

    public function scopeOutOfStock(Builder $query): Builder
    {
        return $query->where('quantity_available', 0);
    }

    public function isLowStock(): bool
    {
        return $this->quantity_available <= $this->minimum_stock;
    }

    public function isOutOfStock(): bool
    {
        return $this->quantity_available === 0;
    }

    public function loanDetails(): HasMany
    {
        return $this->hasMany(LoanDetail::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
