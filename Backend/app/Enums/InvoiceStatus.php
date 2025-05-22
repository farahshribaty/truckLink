<?php

namespace App\Enums;

enum InvoiceStatus : int
{
    case Unpaid = 0;
    case Paid = 1;
    case Failed = 2;

    public function label(): string
    {
        return match($this) {
            self::Unpaid => 'unpaid',
            self::Paid => 'paid',
            self::Failed => 'failed',
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
