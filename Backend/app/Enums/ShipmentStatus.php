<?php

namespace App\Enums;

enum ShipmentStatus : int
{
    case PENDING = 0;
    case ARRIVED_TO_BRANCH = 1 ;
    case ASSIGNED_TO_TRIP = 2;
    case ON_THE_WAY = 3;
    case REACHED_DESTINATION = 4;
    case READY_TO_DELIVER = 5;
    case DELIVERED = 6;
    case CANCELLED = 7;
    case SUSPENDED = 8;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::ARRIVED_TO_BRANCH => 'arrived to branch',
            self::ASSIGNED_TO_TRIP => 'assigned to trip',
            self::ON_THE_WAY => 'on the way',
            self::REACHED_DESTINATION => 'reached destination',
            self::READY_TO_DELIVER => 'ready to deliver',
            self::DELIVERED => 'delivered',
            self::CANCELLED => 'cancelled',
            self::SUSPENDED => 'suspended',
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
