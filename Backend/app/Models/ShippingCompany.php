<?php

namespace App\Models;

use App\Traits\HasFiles;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use willvincent\Rateable\Rating;

class ShippingCompany extends Model
{
    use HasFactory ,HasFiles;

    /**
     * The table associated with the model.
     */
    protected $table = 'shipping_companies';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'shipping_company_user_id',
        'company_name',
        'company_email',
        'company_image',
        'cover_image',
        'description',
        'founding_date',
        'start_day',
        'end_day',
        'start_hour',
        'end_hour',
        'shipping_type',
        'is_available',
    ];

    protected $casts = [
        'is_available' => 'boolean'
    ];
    /**
     * Get the user that owns the shipping company.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(ShippingCompanyUser::class, 'shipping_company_user_id');
    }

    /**
     * Get the files for the shipping company.
     */
    public function files(): HasMany
    {
        return $this->hasMany(ShippingCompanyFile::class, 'shipping_company_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class, 'shipping_company_id');
    }

    public function materials()
    {
        return $this->belongsToMany(TransferredMaterial::class, 'shipping_company_materials')
                    ->withTimestamps();
    }

    public function verificationRequest(): HasOne
    {
        return $this->hasOne(VerificationRequest::class, 'company_id');
    }

    /**
     * Get the company image URL.
     */
    public function getImageUrlAttribute(): ?string
    {
        if ($this->company_image) {
            return Storage::url($this->company_image);
        }
        
        return null;
    }

    /**
     * Get a summary of the company profile.
     */
    public function getCompanyProfileAttribute(): string
    {
        return "Company: {$this->company_name}, Type: {$this->shipping_type}";
    }

    /**
     * Scope a query to filter by shipping type.
     */
    public function scopeOfType(Builder $query, string $shippingType): Builder
    {
        return $query->where('shipping_type', $shippingType);
    }

    /**
     * Scope a query to only include shipping companies of a specific user.
     */
    public function scopeOfUser(Builder $query, int $userId): Builder
    {
        return $query->where('shipping_company_user_id', $userId);
    }

    /**
     * Scope a query to search companies by name.
     */
    public function scopeSearchByName(Builder $query, string $search): Builder
    {
        return $query->where('company_name', 'LIKE', "%{$search}%");
    }

    /**
     * Get company by name.
     */
    public static function findByName(string $name): ?self
    {
        return static::where('company_name', $name)->first();
    }

    /**
     * Check if the company has active shipments.
     */
    public function hasActiveShipments(): bool
    {
        return $this->shipments()
            ->whereIn('shipment_status', ['pending', 'in_progress', 'in_transit'])
            ->exists();
    }

    public function shipments()
    {
        return $this->hasMany(Shipment::class , 'shipping_company_id');
    }

    public function offers()
    {
        return $this->hasMany(ShippingOffer::class , 'shipping_company_id');
    }

    public function shipmentRatings()
    {
        return $this->hasManyThrough(Rating::class,Shipment::class,'shipping_company_id', 'rateable_id' )
        ->where('rateable_type', Shipment::class);
    }

    public function averageRating()
    {
        return $this->shipmentRatings()->avg('rating');
    }

    public static function filterWhoShouldSee(ShipmentRequest $shipment)
    {
        return self::whereHas('branches', function ($query) use ($shipment) {
            $query->where('city_id', $shipment->factoryAddress->city_id);
        })
        ->whereHas('materials', function ($query) use ($shipment) {
            $materialIds = $shipment->items->pluck('transferred_materials_id')->toArray();
            $query->whereIn('transferred_materials.id', $materialIds);
        })
        ->get();
    }

}