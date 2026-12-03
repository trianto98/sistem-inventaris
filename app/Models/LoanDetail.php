<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LoanDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'stock_id',
        'quantity',
        'notes',
    ];

    protected $attributes = [
        'quantity_returned' => 0,
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'quantity_returned' => 'integer',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class);
    }

    protected function quantityRemaining(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->quantity
                - $this->quantity_returned,
        );
    }

    public function isFullyReturned(): bool
    {
        return $this->quantity_returned === $this->quantity;
    }

    public function returnDetails(): HasMany
    {
        return $this->hasMany(ReturnDetail::class);
    }

    public function stockMovement(): HasOne
    {
        return $this->hasOne(StockMovement::class);
    }
}
