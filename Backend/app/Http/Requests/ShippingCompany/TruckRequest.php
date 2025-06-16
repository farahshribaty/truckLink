<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TruckRequest extends FormRequest
{
    public function rules(): array
    {
        $userId = (int) $this->route('driverId');

        if ($this->isUpdateRoute()) {
            return [
               'plate_number' => ['sometimes','string','regex:/^TRK-\d{4}$/',Rule::unique('trucks', 'plate_number')->ignore($userId)],
               'capacity' => 'sometimes|numeric|min:1',
               'truck_type' => 'sometimes|string|max:255|in:1,2,3,4',
               'status' => 'sometimes', 'in:0,1,2',
            ];
        }
        return [
            'plate_number' => ['required','string','regex:/^TRK-\d{4}$/','unique:trucks,plate_number'. $this->id],
            'capacity' => 'required|numeric|min:1',
            'truck_type' => 'required|string|max:255|in:1,2,3,4',
        ];
    }
    private function isUpdateRoute(): bool
    {
        return $this->routeIs('truck.update');
    }
}
