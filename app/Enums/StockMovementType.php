<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Opening = 'opening';

    case StockIn = 'stock_in';

    case StockOut = 'stock_out';

    case Loan = 'loan';

    case Return = 'return';

    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Saldo Awal',
            self::StockIn => 'Penambahan Stok',
            self::StockOut => 'Pengurangan Stok',
            self::Loan => 'Peminjaman',
            self::Return => 'Pengembalian',
            self::Adjustment => 'Penyesuaian Stok',
        };
    }
}
