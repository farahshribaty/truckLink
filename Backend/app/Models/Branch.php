<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use HasFactory , SoftDeletes;

    protected $fillable = [
        'shipping_company_id',
        'city_id',
        'location',
        'email',
        'phone',
        'is_main',
        'manager_name',
        'opening_time',
        'closing_time',
    ];

    protected $casts = [
        'is_main' => 'boolean',
        'opening_time' => 'datetime:H:i',
        'closing_time' => 'datetime:H:i'
    ];

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class , 'shipping_company_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class , 'city_id');
    }

    protected static function booted()
    {
        static::saving(function ($branch) {
            // If setting this branch as main
            if ($branch->is_main) {
                Branch::where('shipping_company_id', $branch->shipping_company_id)
                    ->where('city_id', $branch->city_id)
                    ->where('id', '!=', $branch->id)
                    ->where('is_main', true)
                    ->update(['is_main' => false]);
            }
        });
    }
    
    public function scopeMain($query)
    {
        return $query->where('is_main', true);
    }
    
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }
}
