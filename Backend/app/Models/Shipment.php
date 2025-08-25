<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use willvincent\Rateable\Rateable;

class Shipment extends Model
{
    use HasFactory , Rateable;

    protected $fillable = [
        'shipment_request_id',
        'shipping_company_id',
        'tracking_code',
        'total_weight',
        'total_volume',
        'payment_status',
        'shipment_status',
        'delivered_at',
        'trip_id'
    ];
   
    protected $casts = [
        'delivered_at' => 'datetime',
        'shipment_status' => ShipmentStatus::class,
    ];

    public function shipmentRequest()
    {
        return $this->belongsTo(ShipmentRequest::class , 'shipment_request_id');
    }

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class, 'shipping_company_id');
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class , 'shipment_id');
    }

    public function acceptedOffer()
    {
        return $this->hasOne(ShippingOffer::class, 'shipment_request_id', 'shipment_request_id')
                ->where('status', RequestStatus::Accepted->value);
    }
    
    public function trip()
    {
        return $this->belongsTo(Trip::class, 'trip_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(ShipmentStatusLog::class);
    }

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('shipping_company_id', $companyId);
    }

}
