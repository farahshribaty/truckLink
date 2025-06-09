<?php

namespace App\Enums;

enum ShipmentStatus : int
{
    case Pending = 0;
    case Accepted = 1;
    case Rejected = 2;

    public function label(): string
    {
        return match($this) {
            self::Pending => 'pending',
            self::Accepted => 'accepted',
            self::Rejected => 'rejected',
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
