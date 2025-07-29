<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Truck extends Model
{
    use HasFactory, SoftDeletes;
        
    protected $fillable = [
        'shipping_company_id',
        'plate_number',
        'capacity',
        'truck_type',
        'status',
        'is_available'
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ]; 

    public function shippingCompany()
    {
        $this->belongsTo(ShippingCompany::class , 'shipping_company_id');
    }
    public function trip()
    {
        $this->belongsTo(Trip::class , 'truck_id');
    }

    protected static function booted()
    {
        static::saving(function ($truck) {
            if ($truck->isDirty('status') && $truck->status != AccountStatus::ACTIVE->value) {
                $truck->is_available = false;
            }
            if ($truck->isDirty('status') && $truck->status == AccountStatus::ACTIVE->value) {
                $truck->is_available = true;
            }
        });
    }
}
