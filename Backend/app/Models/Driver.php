<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Driver extends Model
{
    use HasFactory;
    
    protected $fillable= [
        'shipping_company_id',
        'first_name',
        'last_name',
        'phone',
        'age',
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
}
