<?php

namespace App\Enums;

enum ShippingType: int 
{
    case Full = 0;
    case Partial = 1;
    case Both = 2;

    public function label(): string
    {
        return match($this) {
            self::Full => 'Full',
            self::Partial => 'Partial',
            self::Both => 'Full and Partial', 
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
