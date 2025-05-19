<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_request_id',
        'shippig_company_id',
        'tracking_code',
        'total_weight',
        'total_volume',
        'payment_status',
        'shipment_status',
        'delivered_at',
    ];
   
    protected $casts = [
        'shipment_status' => 'integer',
    ];

    public function shipmentRequest()
    {
        return $this->belongsTo(ShipmentRequest::class , 'shipment_request_id');
    }

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class, 'shippig_company_id');
    }
}
