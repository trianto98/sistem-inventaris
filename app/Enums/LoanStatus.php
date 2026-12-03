<?php

namespace App\Enums;

enum LoanStatus: string
{
    case Pending = 'pending';

    case Approved = 'approved';

    case Rejected = 'rejected';

    case Cancelled = 'cancelled';

    case PartiallyReturned = 'partially_returned';

    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Persetujuan',
            self::Approved => 'Disetujui',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
            self::PartiallyReturned => 'Dikembalikan Sebagian',
            self::Returned => 'Dikembalikan',
        };
    }

    public function isOutstanding(): bool
    {
        return in_array($this, [
            self::Approved,
            self::PartiallyReturned,
        ], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [
            self::Rejected,
            self::Cancelled,
            self::Returned,
        ], true);
    }
}
