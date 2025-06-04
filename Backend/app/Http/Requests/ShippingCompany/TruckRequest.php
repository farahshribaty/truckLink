<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class TruckRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'plate_number' => ['required','string','regex:/^TRK-\d{4}$/','unique:trucks,plate_number'. $this->id],
            'capacity' => 'required|numeric|min:1',
            'truck_type' => 'required|string|max:255|in:1,2,3,4',
            'status' => 'required|in:0,1,2',
        ];
    }
}
