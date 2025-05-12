<?php

namespace App\Enums;

enum ShipmentRequestEnum: int
{
    case Pending = 0;
    case Accepted = 1;
    case Canceled = 2;
    
    /**
     * Get the label for the enum value.
     *
     * @return string
     */
    public function label(): string
    {
        return match($this) {
            self::Pending => __('messages.status_pending'),
            self::Accepted => __('messages.status_accepted'),
            self::Canceled => __('messages.status_canceled'),
        };
    }
    
    /**
     * Get all enum cases as an array.
     *
     * @return array
     */
    public static function toArray(): array
    {
        return [
            self::Pending->value => self::Pending->label(),
            self::Accepted->value => self::Accepted->label(),
            self::Canceled->value => self::Canceled->label(),
        ];
    }
    
    /**
     * Get the label for a given enum value.
     *
     * @param int $value
     * @return string
     */
    public static function getLabel(int $value): string
    {
        return match($value) {
            self::Pending->value => __('messages.status_pending'),
            self::Accepted->value => __('messages.status_accepted'),
            self::Canceled->value => __('messages.status_canceled'),
            default => __('messages.status_unknown'),
        };
    }
}