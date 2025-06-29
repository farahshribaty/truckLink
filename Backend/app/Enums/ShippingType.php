<?php

namespace App\Enums;

enum ShippingType: int 
{
    case DOOR_TO_DOOR = 0;
    case PARTIAL = 1;
    case Both = 2;

    public function label(): string
    {
        return match($this) {
            self::DOOR_TO_DOOR => 'Door to door',
            self::PARTIAL => 'Partial',
            self::Both => 'Door to door and Partial', 
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
