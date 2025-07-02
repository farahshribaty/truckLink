<?php

namespace App\Enums;

enum TripStatus: int
{
    case PENDING = 0;
    case ON_THE_WAY = 1;
    case ARRIVED_TO_CHECKPOINT = 2;
    case FINISHED = 3;
    case CANCELLED = 4;
    case SUSPENDED = 5;
  


    public function label(): string
    {
        return match($this) {
            self::PENDING => __('messages.trip_status_pending'),     
            self::ON_THE_WAY => __('messages.trip_status_on_the_way'), 
            self::ARRIVED_TO_CHECKPOINT => __('messages.trip_status_arrived_to_checkpoint'), 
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