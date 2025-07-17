<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Enums\ShipmentRequestEnum;
use App\Enums\ShippingType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
        'shipping_company_id',
        'factory_address_id',
        'customs_document_id',
        'shipping_type',
        'is_express',
        'receiver_name',
        'receiver_phone',
        'receiver_national_id',
        'receiver_city_id',
        'receiver_latitude',
        'receiver_longitude',
        'receiver_address',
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
        'shipping_type' => 'integer',
        'status' => 'integer',
    ];
    protected $appends = [
        'customs_document_url',
        'shipping_type_text',
        'status_text'
    ];

    /**
     * Get the customs document file associated with the shipment request.
     */
    public function customsDocument()
    {
        return $this->belongsTo(FactoryFile::class, 'customs_document_id');
    }

    /**
     * Get customs document URL through the relationship.
     *
     * @return string|null
     */
    public function getCustomsDocumentUrlAttribute()
    {
        $url = $this->customsDocument?->file_url;

        if (!$url) {
            return null;
        }
    
        return preg_replace('#^/storage/#', '', $url);
    }

    /**
     * Get customs document file ID for direct access.
     *
     * @return int|null
     */
    public function getCustomsDocumentFileIdAttribute()
    {
        return $this->customs_document_id;
    }

    /**
     * Get the factory that owns the shipment request.
     */
    public function factory()
    {
        return $this->belongsTo(Factory::class , 'factory_id');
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
     * Get shipping type label.
     *
     * @return string
     */
    

    /**
     * Get status label.
     *
     * @return string
     */
    public function getStatusTextAttribute()
    {
        return ShipmentRequestEnum::getLabel((int)$this->status);
    }

    /**
     * Scope a query to only include pending shipment requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePending($query)
    {
        return $query->where('status', ShipmentRequestEnum::Pending->value);
    }

    /**
     * Scope a query to only include accepted shipment requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAccepted($query)
    {
        return $query->where('status', ShipmentRequestEnum::Accepted->value);
    }

    /**
     * Scope a query to only include canceled shipment requests.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCanceled($query)
    {
        return $query->where('status', ShipmentRequestEnum::Canceled->value);
    }

    /**
     * Scope a query to filter by shipping type.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $type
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
     * Can be edited only if status is not accepted and no offers exist.
     *
     * @return bool
     */
    public function canBeEdited()
    {
        // Cannot edit if the status is accepted
        if ($this->status === ShipmentRequestEnum::Accepted->value) {
            return false;
        }
        
        // Check if offers exist (assuming there's an offers relationship)
        if (method_exists($this, 'offers')) {
            return !$this->offers()->exists();
        }
        
        return true;
    }

    /**
     * Check if the shipment request can be deleted.
     * Can be deleted only if status is not accepted and no offers exist.
     *
     * @return bool
     */
    public function canBeDeleted()
    {
        // Cannot delete if the status is accepted
        if ($this->status === ShipmentRequestEnum::Accepted->value) {
            return false;
        }
        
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
        return $this->shipping_type === ShippingType::PARTIAL->value;
    }

    /**
     * Check if the shipment request is full (door to door).
     *
     * @return bool
     */
    public function isFull()
    {
        return $this->shipping_type === ShippingType::DOOR_TO_DOOR->value;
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

    /**
     * Check if the shipment request is pending.
     * 
     * @return bool
     */
    public function isPending()
    {
        return $this->status === ShipmentRequestEnum::Pending->value;
    }
    public function canBeCancelled(): bool
    {
        // Must be in Pending status
        if ($this->status !== ShipmentRequestEnum::Pending->value) {
            return false;
        }
        
        // Must not have an accepted offer
        if ($this->accepted_offer_id !== null) {
            return false;
        }
        
        // Optionally: Check if there are any offers at all
        // You can customize this logic based on your business requirements
        // Currently allowing cancellation even if there are offers, as long as none are accepted
        
        return true;
    }

    /**
     * Check if the shipment request is cancelled.
     *
     * @return bool
     */
    public function isCancelled(): bool
    {
        return $this->status === ShipmentRequestEnum::Canceled->value;
    }
    /**
     * Check if the shipment request is accepted.
     * 
     * @return bool
     */
    public function isAccepted()
    {
        return $this->status === ShipmentRequestEnum::Accepted->value;
    }

    /**
     * Check if the shipment request is canceled.
     * 
     * @return bool
     */
    public function isCanceled()
    {
        return $this->status === ShipmentRequestEnum::Canceled->value;
    }

    /**
     * Set status to accepted.
     *
     * @return bool
     */
    public function accept()
    {
        $this->status = ShipmentRequestEnum::Accepted->value;
        return $this->save();
    }

    /**
     * Set status to canceled.
     *
     * @return bool
     */
    public function cancel()
    {
        $this->status = ShipmentRequestEnum::Canceled->value;
        return $this->save();
    }

    /**
     * Set status to pending.
     *
     * @return bool
     */
    public function setPending()
    {
        $this->status = ShipmentRequestEnum::Pending->value;
        return $this->save();
    }

    public function currentCompanyOffer()
    {
        return $this->hasOne(ShippingOffer::class)
            ->where('shipping_company_id', auth('shipping')->id())
            ->where('status', '!=', RequestStatus::Rejected->value);
    }

    /**
     * Get all offers for this shipment request.
     */
    public function offers()
    {
        return $this->hasMany(ShippingOffer::class);
    }

    /**
     * Get the accepted offer for this shipment request.
     */
    public function acceptedOffer()
    {
        return $this->belongsTo(ShippingOffer::class, 'accepted_offer_id');
    }

    /**
     * Check if this shipment request has any offers.
     */
    public function hasOffers()
    {
        return $this->offers_count > 0;
    }

    /**
     * Check if this shipment request has an accepted offer.
     */
    public function hasAcceptedOffer()
    {
        return $this->accepted_offer_id !== null;
    }
        
    public function clarifications(): HasMany
    {
        return $this->hasMany(Clarification::class);
    }

    public function clarificationReply(): HasMany
    {
        return $this->hasMany(ClarificationReply::class ,'shipment_request_id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class ,'shipment_request_id');
    }
/**
     * Get the total weight of all items in this shipment request.
     *
     * @return float
     */
    public function getTotalWeightAttribute(): float
    {
        return $this->items->sum('weight') ?? 0;
    }

    /**
     * Get the total volume of all items in this shipment request.
     *
     * @return float
     */
    public function getTotalVolumeAttribute(): float
    {
        return $this->items->sum('volume') ?? 0;
    }

    /**
     * Get formatted total weight with unit.
     *
     * @return string
     */
    public function getFormattedTotalWeightAttribute(): string
    {
        return number_format($this->total_weight, 2) . ' kg';
    }

    /**
     * Get formatted total volume with unit.
     *
     * @return string
     */
    public function getFormattedTotalVolumeAttribute(): string
    {
        return number_format($this->total_volume, 2) . ' m³';
    }

    /**
     * Get the shipping company associated with the shipment request.
     */
    public function shippingCompany()
    {
        return $this->belongsTo(ShippingCompany::class, 'shipping_company_id');
    }

}