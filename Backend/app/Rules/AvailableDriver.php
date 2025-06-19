<?php

namespace App\Rules;

use App\Models\Driver;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableDriver implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = Driver::where('id', $value)->where('is_available', true)->exists();

        if (!$exists) {
            $fail(__('messages.driver_not_available')); 
        }
    }
}
