<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationRequest extends Model
{
    protected $fillable = [
        'factory_id',
        'company_id',
        'status',
        'submitted_at'
    ];

    public function shippingCompany() : BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class, 'company_id');
    }

    public function ownedFactory() : BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }
}
