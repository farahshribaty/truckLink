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
        'accepted_offer_id'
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
        // 'shipping_type_text',
        'status_text'
    ];

  
    public function customsDocument()
    {
        return $this->belongsTo(FactoryFile::class, 'customs_document_id');
    }

    public function getCustomsDocumentUrlAttribute()
    {
        $url = $this->customsDocument?->file_url;

        if (!$url) {
            return null;
        }
    
        return preg_replace('#^/storage/#', '', $url);
    }

    public function getCustomsDocumentFileIdAttribute()
    {
        return $this->customs_document_id;
    }

    public function factory()
    {
        return $this->belongsTo(Factory::class , 'factory_id');
    }

    public function factoryAddress()
    {
        return $this->belongsTo(FactoryAddress::class);
    }

    public function receiverCity()
    {
        return $this->belongsTo(City::class, 'receiver_city_id');
    }

    public function items()
    {
        return $this->hasMany(ShipmentRequestItem::class);
    }

    public function getStatusTextAttribute()
    {
        return ShipmentRequestEnum::getLabel((int)$this->status);
    }

    public function scopePending($query)
    {
        return $query->where('status', ShipmentRequestEnum::Pending->value);
    }

    public function scopeAccepted($query)
    {
        return $query->where('status', ShipmentRequestEnum::Accepted->value);
    }

    public function scopeCanceled($query)
    {
        return $query->where('status', ShipmentRequestEnum::Canceled->value);
    }

    public function scopeByShippingType($query, $type)
    {
        return $query->where('shipping_type', $type);
    }

    public function scopeByExpressStatus($query, $isExpress)
    {
        return $query->where('is_express', $isExpress);
    }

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

    public function isPartial()
    {
        return $this->shipping_type === ShippingType::PARTIAL->value;
    }

    public function isFull()
    {
        return $this->shipping_type === ShippingType::DOOR_TO_DOOR->value;
    }

    public function isExpress()
    {
        return $this->is_express;
    }

    public function isPending()
    {
        return $this->status === ShipmentRequestEnum::Pending->value;
    }
    public function canBeCancelled(): bool
    {
        if ($this->status !== ShipmentRequestEnum::Pending->value) {
            return false;
        }
        
        if ($this->accepted_offer_id !== null) {
            return false;
        }
        
        return true;
    }

    public function isCancelled(): bool
    {
        return $this->status === ShipmentRequestEnum::Canceled->value;
    }
   
    public function isAccepted()
    {
        return $this->status === ShipmentRequestEnum::Accepted->value;
    }

    public function isCanceled()
    {
        return $this->status === ShipmentRequestEnum::Canceled->value;
    }

    public function accept()
    {
        $this->status = ShipmentRequestEnum::Accepted->value;
        return $this->save();
    }

    public function cancel()
    {
        $this->status = ShipmentRequestEnum::Canceled->value;
        return $this->save();
    }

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

    public function offers()
    {
        return $this->hasMany(ShippingOffer::class);
    }

    public function acceptedOffer()
    {
        return $this->belongsTo(ShippingOffer::class, 'accepted_offer_id');
    }

    public function hasOffers()
    {
        return $this->offers_count > 0;
    }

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

    public function getTotalWeightAttribute(): float
    {
        return $this->items->sum('weight') ?? 0;
    }

    public function getTotalVolumeAttribute(): float
    {
        return $this->items->sum('volume') ?? 0;
    }

    public function getFormattedTotalWeightAttribute(): string
    {
        return number_format($this->total_weight, 2) . ' kg';
    }

    public function getFormattedTotalVolumeAttribute(): string
    {
        return number_format($this->total_volume, 2) . ' m³';
    }

  
    public function shippingCompany()
    {
        return $this->belongsTo(ShippingCompany::class, 'shipping_company_id');
    }

    public function factoryCity()
    {
        return $this->hasOneThrough(City::class,FactoryAddress::class,
            'id',               // factory_addresses.id
            'id',               // cities.id
            'factory_address_id',// shipment_requests.factory_address_id
            'city_id'           // factory_addresses.city_id
        );
    }

}