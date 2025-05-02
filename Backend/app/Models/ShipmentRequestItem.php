<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentRequestItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shipment_request_id',
        'transferred_materials_id',
        'product_name',
        'product_image',
        'description',
        'is_fragile',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_fragile' => 'boolean',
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
    public function material()
    {
        return $this->belongsTo(TransferredMaterial::class, 'transferred_materials_id');
    }
}