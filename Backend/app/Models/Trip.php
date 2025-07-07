<?php

namespace App\Models;

use App\Enums\TripStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'truck_id',
        'driver_id',
        'shipping_company_id',
        'start_city_id',
        'end_city_id',
        'start_time',
        'end_time',
        'type',
        'status',
        'total_distance',
        'estimated_time',
        'trip_code',
        'device_id',
        'lat',
        'long',
    ];

    protected $casts = [
        'status' => TripStatus::class,
        'truck_id' => 'integer',
        'driver_id' => 'integer',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'estimated_time' => 'integer',
        'total_distance' => 'float',
    ];

    public function truck()
    {
        return $this->belongsTo(Truck::class,'truck_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class,'driver_id');
    }

    public function shippingCompany()
    {
        return $this->belongsTo(ShippingCompany::class , 'shipping_company_id');
    }

    public function checkpoints()
    {
        return $this->hasMany(TripCheckpoint::class ,'trip_id');
    }
    
    public function shipments()
    {
        return $this->hasMany(Shipment::class,'trip_id');
    }

    public function startCity()
    {
        return $this->belongsTo(City::class, 'start_city_id');
    }

    public function endCity()
    {
        return $this->belongsTo(City::class, 'end_city_id');
    }

    public function statusLogs()
    {
        return $this->hasMany(TripStatusLog::class);
    }

}
