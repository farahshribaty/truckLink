<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'shipment_request_id',
        'name',
        'category_id',
        'description',
        'image',
        'is_breakable',
    ];

    protected $casts = [
        'is_breakable' => 'boolean',
    ];

    /**
     * Get the shipment request that owns the item.
     */
    public function shipmentRequest()
    {
        return $this->belongsTo(ShipmentRequest::class);
    }

    /**
     * Get the material category for this item.
     */
    public function category()
    {
        return $this->belongsTo(TransferredMaterial::class, 'category_id');
    }
}