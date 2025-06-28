<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShippingOffer extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'shipment_request_id',
        'shipping_company_id',
        'estimated_cost',
        'estimated_time',
        'notes',
        'status',
        'valid_until',
        'receiver_branch_ids',
        'delivery_branch_id',
    ];

    protected $casts = [
        'receiver_branch_ids' => 'array',
        'delivery_branch_id' => 'integer',
        'status' => 'integer',
        'estimated_time' => 'datetime',
        'valid_until' => 'datetime',
        'shipment_request_id' => 'integer',

    ];

    public function shipmentRequest()
    {
        return $this->belongsTo(ShipmentRequest::class);
    }
    
    public function shippingRequest()
    {
        return $this->shipmentRequest();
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
    
    public function isPending()
    {
        return $this->status === 0; // RequestStatus::Pending->value
    }

    public function isAccepted()
    {
        return $this->status === 1; // RequestStatus::Accepted->value
    }

    public function isRejected()
    {
        return $this->status === 2; // RequestStatus::Rejected->value
    }

    public function isExpired()
    {
        return $this->valid_until && now()->gt($this->valid_until);
    }

    protected static function booted()
    {
        static::created(function ($offer) {
            $offer->shipmentRequest()->increment('offers_count');
        });

        static::deleted(function ($offer) {
            $offer->shipmentRequest()->decrement('offers_count');
        });
    }
}