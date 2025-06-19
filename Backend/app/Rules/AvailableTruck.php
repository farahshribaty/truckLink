<?php

namespace App\Rules;

use App\Models\Truck;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailableTruck implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $exists = Truck::where('id', $value)->where('is_available', true)->exists();

        if (!$exists) {
            $fail(__('messages.truck_not_available')); 
        }
    }
}
