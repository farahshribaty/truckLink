<?php

namespace App\Http\Requests\ShippingCompany;

use App\Enums\TripStatus;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTripStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required','integer'],
            'checkpoint_id' => ['nullable','required_if:status,' . TripStatus::AT_CHECKPOINT->value]
        ];
    }
}
