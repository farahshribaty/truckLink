<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendTripLinkRequest extends FormRequest
{

    public function rules(): array
    {
        return [
            'trip_id' => 'required|exists:trips,id',
        ];
    }
}
