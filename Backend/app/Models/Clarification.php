<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Clarification extends Model
{
    protected $fillable = [
        'shipment_request_id',
        'shipping_company_id',
        'comment',
        'image',
    ];

    protected $casts = [
        'shipment_request_id' => 'integer',
    ];
    
    public function shipmentRequest(): BelongsTo
    {
        return $this->belongsTo(ShipmentRequest::class , 'shipment_request_id');
    }

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class, 'shipping_company_id');
    }

}
