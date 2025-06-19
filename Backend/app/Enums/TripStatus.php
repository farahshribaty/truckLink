<?php

namespace App\Enums;

enum TripStatus: int
{
    case PENDING = 0;
    case ONTHEWAY = 1;
    case FINISHED = 2;
    case CANCELLED = 3;
    case SUSPENDED = 4;
  


    public function label(): string
    {
        return match($this) {
            self::PENDING => __('messages.trip_status_pending'),     
            self::ONTHEWAY => __('messages.trip_status_on_the_way'), 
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