<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'factory_id',
        'factory_address_id',
        'customs_declaration',
        'request_type',
        'is_instant',
        'status',
        'recipient_full_name',
        'recipient_contact_number',
        'recipient_national_id',
        'recipient_city_id',
        'recipient_latitude',
        'recipient_longitude',
    ];

    protected $casts = [
        'request_type' => 'integer',
        'is_instant' => 'boolean',
        'recipient_latitude' => 'decimal:8',
        'recipient_longitude' => 'decimal:8',
    ];

    /**
     * Get the factory that owns the shipment request.
     */
    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    /**
     * Get the factory address used for this shipment.
     */
    public function factoryAddress()
    {
        return $this->belongsTo(FactoryAddress::class, 'factory_address_id');
    }

    /**
     * Get the city of the recipient.
     */
    public function recipientCity()
    {
        return $this->belongsTo(City::class, 'recipient_city_id');
    }

    /**
     * Get the shipment items for this request.
     */
    public function shipments()
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /**
     * Get the shipping offers for the shipment request.
     */
    public function shippingOffers()
    {
        return $this->hasMany(ShippingOffer::class);
    }

    /**
     * Check if the shipment request has any shipping offers.
     */
    public function hasOffers()
    {
        return $this->shippingOffers()->exists();
    }

    /**
     * Check if the shipment request has any accepted offer.
     */
    public function hasAcceptedOffer()
    {
        return $this->shippingOffers()->where('is_accepted', true)->exists();
    }
}