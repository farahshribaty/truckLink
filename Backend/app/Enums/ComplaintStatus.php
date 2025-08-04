<?php

namespace App\Enums;

enum ComplaintStatus: int {
    case Pending = 0;
    case InProgress = 1;
    case Escalated = 2;
    case Solved = 3;

    public function label(): string
    {
        return match($this) {
            self::Pending => 'Pending',
            self::InProgress => 'InProgress',
            self::Escalated => 'Escalated',
            self::Solved => 'Solved',
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}