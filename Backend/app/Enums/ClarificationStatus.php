<?php

namespace App\Enums;

enum ClarificationStatus: int
{
    case Pending = 0;
    case Answered = 1;
    case Rejected = 2;

    public function label(): string
    {
        return match($this->value) {
            self::Pending->value => __('messages.status_pending'),
            self::Answered->value => __('messages.status_answered'),
            self::Rejected->value => __('messages.status_rejected'),
            default => __('messages.status_unknown'),
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}