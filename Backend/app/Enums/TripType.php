<?php

namespace App\Enums;

enum TripType: int 
{
    case DoorToDoor = 0;
    case PARTIAL = 1;

    public function label(): string
    {
        return match($this) {
            self::DoorToDoor => 'Door to door',
            self::PARTIAL => 'Partial',
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}

