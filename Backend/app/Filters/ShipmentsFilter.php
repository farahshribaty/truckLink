<?php

namespace App\Filters;

use Illuminate\Http\Request;

class ShipmentsFilter
{
    protected Request $request;

    protected array $safeParams = ['page', 'perPage', 'sort', 'order'];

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
        return (int) $this->request->get('perPage', 15);
    }
}
