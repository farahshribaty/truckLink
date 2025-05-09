<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingOffer extends Model
{
    protected $fillable = [
        'shipping_request_id',
        'shipping_company_id',
        'price',
        'estimated_time',
        'notes',
        'status',
        'receiver_branch_ids',
        'delivery_branch_id',
    ];

    protected $casts = [
        'receiver_branch_ids' => 'array',
        'price' => 'decimal:2',
        'estimated_time' => 'decimal:2',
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
