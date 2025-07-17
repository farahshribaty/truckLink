<?php

namespace App\Enums;

enum AccountStatus: int
{
    case PENDING = 0;
    case ACTIVE = 1;
    case VERIFIED = 2;
    case BLOCKED = 3;
    case SUSPENDED = 4;
    case DELETED = 5;
    case AVAILABLE = 6;
    case UNAVAILABLE = 7;
    case UNACTIVE = 8;
    case REJECT = 9;

    public function label(): string
    {
        return match($this) {
            self::PENDING => 'Pending',
            self::ACTIVE => 'Active',
            self::VERIFIED => 'Verified',
            self::BLOCKED => 'Blocked',
            self::SUSPENDED => 'Suspended',
            self::DELETED => 'Deleted',
            self::AVAILABLE => 'Available',
            self::UNAVAILABLE => 'Unavailable',
            self::UNACTIVE => 'Unactive',
            self::REJECT => 'REJECT',

        };
    }
    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
