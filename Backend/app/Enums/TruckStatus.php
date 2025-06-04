<?php

namespace App\Enums;

enum TruckStatus: int
{
    case INACTIVE = 0;
    case ACTIVE = 1;
    case MAINTENANCE = 2;

    public function label(): string
    {
        return match($this) {
            self::INACTIVE => 'Inactive',
            self::ACTIVE => 'Active',
            self::MAINTENANCE => 'MAINTENANCE',
        };
    }
    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
