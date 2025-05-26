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
        'weight',
        'volume',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_fragile' => 'boolean',
        'weight' => 'decimal:2',
        'volume' => 'decimal:2',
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
        return $this->belongsTo(TransferredMaterial::class, 'transferred_materials_id');
    }

    /**
     * Get formatted weight with unit.
     *
     * @return string
     */
    public function getFormattedWeightAttribute(): string
    {
        return $this->weight ? number_format($this->weight, 2) . ' kg' : 'N/A';
    }

    /**
     * Get formatted volume with unit.
     *
     * @return string
     */
    public function getFormattedVolumeAttribute(): string
    {
        return $this->volume ? number_format($this->volume, 2) . ' m³' : 'N/A';
    }
}