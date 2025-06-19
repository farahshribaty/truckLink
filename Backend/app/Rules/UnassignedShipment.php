<?php

namespace App\Rules;

use App\Models\Shipment;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class UnassignedShipment implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $isAssigned = Shipment::where('id', $value)
            ->whereNotNull('trip_id')
            ->exists();

        if ($isAssigned) {
            $fail("هذه الشحنة مخصصة مسبقًا لرحلة ولا يمكن استخدامها.");
        }
    }
}
