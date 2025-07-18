<?php

namespace App\Models;

use App\Enums\AccountStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use HasFactory , SoftDeletes;
    
    protected $fillable= [
        'shipping_company_id',
        'first_name',
        'last_name',
        'phone',
        'age',
        'national_id',
        'account_status',
        'is_available',
    ];

    protected $casts = [
        'account_status' => 'integer',
        'is_available' => 'boolean',
    ];    

    public function shippingCompany() : BelongsTo
    {
        return $this->BelongsTo(ShippingCompany::class , 'shipping_company_id');
    }

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class, 'driver_id');
    }

    protected static function booted()
    {
        static::saving(function ($driver) {
            if ($driver->isDirty('account_status') && $driver->account_status != AccountStatus::ACTIVE->value) {
                $driver->is_available = false;
            }
            if ($driver->isDirty('account_status') && $driver->account_status == AccountStatus::ACTIVE->value) {
                $driver->is_available = true;
            }
        });
    }
}
