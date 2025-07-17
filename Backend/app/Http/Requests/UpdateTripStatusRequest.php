<?php

namespace App\Http\Requests;

use App\Enums\TripStatus;
use App\Rules\TripStatusTransition;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTripStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required','integer',new TripStatusTransition($this->trip,$this->input('checkpoint_id'))],
            'checkpoint_id' => ['nullable','required_if:status,' . TripStatus::AT_CHECKPOINT->value]
        ];
    }
}
