<?php

namespace App\Enums;

enum AiTokenTransactionType: string
{
    case Purchase = 'purchase';
    case Usage = 'usage';
    case UsageReturn = 'usage_return';
    case RefundHold = 'refund_hold';
    case RefundRelease = 'refund_release';

    public function label(): string
    {
        return match ($this) {
            self::Purchase => 'Top up',
            self::Usage => 'Pemakaian',
            self::UsageReturn => 'Pengembalian',
            self::RefundHold => 'Ditahan refund',
            self::RefundRelease => 'Refund ditolak',
        };
    }
}
