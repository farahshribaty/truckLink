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
            self::Pending => __('messages.complaint_status_pending'),
            self::InProgress => __('messages.complaint_status_in_progress'),
            self::Escalated => __('messages.complaint_status_escalated'),
            self::Solved => __('messages.complaint_status_solved'),
        };
    }

    public static function getLabel(int $value): string
    {
        return self::from($value)->label();
    }
}