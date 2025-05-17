<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingOffer extends Model
{
    protected $fillable = [
        'shipment_request_id',
        'shipping_company_id',
        'estimated_cost',
        'estimated_time',
        'notes',
        'status',
        'receiver_branch_ids',
        'delivery_branch_id',
    ];

    protected $casts = [
        'receiver_branch_ids' => 'array',
        'delivery_branch_id' => 'integer',
    ];

    public function shippingRequest()
    {
        return $this->belongsTo(ShipmentRequest::class);
    }

    public function shippingCompany()
    {
        return $this->belongsTo(ShippingCompany::class);
    }

    public function deliveryBranch()
    {
        return $this->belongsTo(Branch::class, 'delivery_branch_id');
    }

    public function receiverBranches()
    {
        return Branch::whereIn('id', $this->receiver_branch_ids ?? [])->get();
    }
    
}
