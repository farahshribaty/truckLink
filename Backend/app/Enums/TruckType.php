<?php

namespace App\Enums;

enum TruckType: int
{
    case FLATBED = 1;
    case REFRIGERATED = 2;
    case TANKER = 3;
    case BOX = 4;
    case OTHER = 5;

    public function label(): string
    {
        return match($this) {
            self::FLATBED      => __('messages.truck_type_flatbed'),
            self::REFRIGERATED => __('messages.truck_type_refrigerated'),
            self::TANKER       => __('messages.truck_type_tanker'),
            self::BOX          => __('messages.truck_type_box'),
            self::OTHER        => __('messages.truck_type_other'),
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }

}