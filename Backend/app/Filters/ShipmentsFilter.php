<?php

namespace App\Filters;

use Illuminate\Http\Request;

class ShipmentsFilter
{
    protected Request $request;

    protected array $safeParams = ['page', 'per_page', 'sort', 'order'];

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function apply($query)
    {
        if ($this->request->filled('shipment_status')) {
            $query->where('shipment_status', $this->request->get('shipment_status'));
        }

        if ($this->request->filled('shipping_type')) {
            $query->whereHas('shipmentRequest', function ($q) {
                $q->where('shipping_type', $this->request->get('shipping_type'));
            });
        }

        if ($this->request->filled('is_express')) {
            $query->whereHas('shipmentRequest', function ($q) {
                $q->where('is_express', $this->request->get('is_express'));
            });
        }

        if ($this->request->filled('factory_city_id')) {
            $factoryCityId = $this->request->get('factory_city_id');
            $query->whereHas('shipmentRequest.factoryAddress', function ($q) use ($factoryCityId) {
                $q->where('city_id', $factoryCityId);
            });
        }

        if ($this->request->filled('receiver_city_ids')) {
            $receiverCityIdsRaw = $this->request->get('receiver_city_ids');
            $receiverCityIds = is_string($receiverCityIdsRaw)
                ? json_decode($receiverCityIdsRaw, true)
                : (array) $receiverCityIdsRaw;

            if (is_array($receiverCityIds) && count($receiverCityIds)) {
                $query->whereHas('shipmentRequest.receiverCity', function ($q) use ($receiverCityIds) {
                    $q->whereIn('id', $receiverCityIds);
                });
            }
        }

        if ($this->request->filled('is_paid')) {
            $query->whereHas('invoice', function ($q) {
                $q->where('status', $this->request->get('is_paid'));
            });
        }

        if ($sortBy = $this->request->get('sort')) {
            $order = $this->request->get('order', 'asc'); 
            $query->orderBy($sortBy, $order);
        } else {
            $query->latest(); 
        }

        return $query;
    }

    public function perPage(): int
    {
        return (int) $this->request->get('per_page', 15);
    }
}
