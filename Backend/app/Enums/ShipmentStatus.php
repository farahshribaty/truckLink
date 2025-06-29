<?php

namespace App\Enums;

enum ShipmentStatus : int
{
    case PENDING = 0;
    case ASSIGNED_TO_TRIP = 1;
    case ON_THE_WAY = 2;
    case REACHED_DESTINATION = 3;
    case READY_TO_DELIVER = 4;
    case DELIVERED = 5;
    case CANCELLED = 6;
    case SUSPENDED = 7;

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'pending',
            self::ASSIGNED_TO_TRIP => 'assigned_to_trip',
            self::ON_THE_WAY => 'on_the_way',
            self::REACHED_DESTINATION => 'reached_destination',
            self::READY_TO_DELIVER => 'ready_to_deliver',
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
