<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShipmentRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'factory_id',
        'factory_address_id',
        'customs_document',
        'shipping_type',
        'is_express',
        'receiver_name',
        'receiver_phone',
        'receiver_national_id',
        'receiver_city_id',
        'receiver_latitude',
        'receiver_longitude',
        'status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_express' => 'boolean',
        'receiver_latitude' => 'float',
        'receiver_longitude' => 'float',
    ];

    /**
     * Shipping Type Constants
     */
    const TYPE_PARTIAL = 'partial';
    const TYPE_DOOR_TO_DOOR = 'door-to-door';

    /**
     * Status Constants
     */
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_ACCEPTED = 'accepted';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * Get the factory that owns the shipment request.
     */
    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    /**
     * Get the factory address associated with the shipment request.
     */
    public function factoryAddress()
    {
        return $this->belongsTo(FactoryAddress::class);
    }

    /**
     * Get the receiver city associated with the shipment request.
     */
    public function receiverCity()
    {
        return $this->belongsTo(City::class, 'receiver_city_id');
    }

    /**
     * Get the items for the shipment request.
     */
    public function items()
    {
        return $this->hasMany(ShipmentRequestItem::class);
    }

    /**
     * Scope a query to only include pending shipment requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePending($query)
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope a query to only include accepted shipment requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAccepted($query)
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    /**
     * Scope a query to filter by shipping type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $type
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByShippingType($query, $type)
    {
        return $query->where('shipping_type', $type);
    }

    /**
     * Scope a query to filter by express status.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param bool $isExpress
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByExpressStatus($query, $isExpress)
    {
        return $query->where('is_express', $isExpress);
    }

    /**
     * Check if the shipment request can be edited.
     * Can be edited only if no offers exist.
     *
     * @return bool
     */
    public function canBeEdited()
    {
        // Check if offers exist (assuming there's an offers relationship)
        if (method_exists($this, 'offers')) {
            return !$this->offers()->exists();
        }
        
        return true;
    }

    /**
     * Check if the shipment request can be deleted.
     * Can be deleted only if no offers exist.
     *
     * @return bool
     */
    public function canBeDeleted()
    {
        // Check if offers exist (assuming there's an offers relationship)
        if (method_exists($this, 'offers')) {
            return !$this->offers()->exists();
        }
        
        return true;
    }

    /**
     * Check if the shipment request is partial.
     *
     * @return bool
     */
    public function isPartial()
    {
        return $this->shipping_type === self::TYPE_PARTIAL;
    }

    /**
     * Check if the shipment request is door to door.
     *
     * @return bool
     */
    public function isDoorToDoor()
    {
        return $this->shipping_type === self::TYPE_DOOR_TO_DOOR;
    }

    /**
     * Check if the shipment request is express.
     * 
     * @return bool
     */
    public function isExpress()
    {
        return $this->is_express;
    }
}