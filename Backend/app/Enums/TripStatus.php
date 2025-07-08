<?php

namespace App\Enums;

enum TripStatus: int
{
    case PENDING = 0;
    case AT_CHECKPOINT = 1;
    case ON_THE_WAY = 2;
    case FINISHED = 3;
    case CANCELLED = 4;
    case SUSPENDED = 5;
  
    public function label(): string
    {
        return match($this) {
            self::PENDING => __('messages.trip_status_pending'),     
            self::AT_CHECKPOINT => __('messages.trip_status_arrived_to_checkpoint'), 
            self::ON_THE_WAY => __('messages.trip_status_on_the_way'), 
            self::FINISHED => __('messages.trip_status_finished'),   
            self::CANCELLED => __('messages.trip_status_cancelled'), 
            self::SUSPENDED => __('messages.trip_status_suspended'), 
        };
    }
    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}