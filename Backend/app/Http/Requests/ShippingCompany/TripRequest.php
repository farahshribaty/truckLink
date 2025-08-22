<?php

namespace App\Http\Requests\ShippingCompany;

use App\Rules\AvailableDriver;
use App\Rules\AvailableTruck;
use App\Rules\UnassignedShipment;
use App\Rules\ValidCheckpointCity;
use Illuminate\Foundation\Http\FormRequest;

class TripRequest extends FormRequest
{
    public function prepareForValidation()
    {
        if (is_string($this->checkpoints)) {
            $this->merge([
                'checkpoints' => json_decode($this->checkpoints, true),
            ]);
        }
        if (is_string($this->shipments)) {
            $this->merge([
                'shipments' => json_decode($this->shipments, true),
            ]);
        }
    }

    public function rules(): array
    {
        $companyId = auth('shipping')->user()->shippingCompany->id;
        if ($this->isUpdateRoute()) {
            return [
                'truck_id' => ['sometimes', 'exists:trucks,id', new AvailableTruck()],
                'driver_id' => ['sometimes', 'exists:drivers,id', new AvailableDriver()],
                'start_time' => 'sometimes|date',
                'end_time' => 'sometimes|date|after_or_equal:start_time',
                'total_distance' => 'sometimes|numeric',
                'estimated_time' => 'sometimes|numeric',
                'checkpoints' => 'sometimes:type,1|array',
                'checkpoints.*' => 'sometimes|exists:cities,id',new ValidCheckpointCity($companyId),
                'shipments' => 'sometimes|array',
                'shipments.*' => ['required', 'integer', 'exists:shipments,id', new UnassignedShipment()],        
            ];
        }
    
        return [
            'truck_id' => ['required', 'exists:trucks,id', new AvailableTruck()],
            'driver_id' => ['required', 'exists:drivers,id', new AvailableDriver()],
            'start_time' => 'nullable|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
            'total_distance' => 'required|numeric',
            'estimated_time' => 'required|numeric',
            'type' => 'required|in:0,1', //0 :door to door , 1:partial
            'checkpoints' => 'required_if:type,1|array',
            'checkpoints.*' => 'sometimes|exists:cities,id',new ValidCheckpointCity($companyId),
            'shipments' => 'sometimes|array',
            'shipments.*' => ['required', 'integer', 'exists:shipments,id', new UnassignedShipment()],        
        ];
    }
    private function isUpdateRoute(): bool
    {
        return $this->routeIs('trip.update');
    }
}
