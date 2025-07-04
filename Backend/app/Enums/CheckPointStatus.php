<?php

namespace App\Enums;

enum CheckPointStatus:int 
{
    case PENDING = 0;
    case ARRIVED = 1;
    case COMPLETED = 2;
    case CANCELLED = 3;
    case SUSPENDED = 4;

    public function label(): string
    {
        return match($this) {
            self::PENDING => __('messages.checkpoint_status_pending'),     
            self::ARRIVED => __('messages.checkpoint_status_arrived'), 
            self::COMPLETED => __('messages.checkpoint_status_completed'), 
            self::CANCELLED => __('messages.checkpoint_status_cancelled'), 
            self::SUSPENDED => __('messages.checkpoint_status_suspended'), 
        };
    }
    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}
