<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class Factory extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'factories';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'factory_name',
        'contact_person',
        'address',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'contact_details',
    ];

    /**
     * Get the user that owns the factory.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(FactoryUser::class, 'user_id');
    }

   

    /**
     * Get formatted contact details.
     */
    public function getContactDetailsAttribute(): string
    {
        return "Contact: {$this->contact_person}, Address: {$this->address}";
    }

    /**
     * Scope a query to search factories by name.
     */
    public function scopeSearchByName(Builder $query, string $search): Builder
    {
        return $query->where('factory_name', 'LIKE', "%{$search}%");
    }

    /**
     * Scope a query to filter factories by address.
     */
    public function scopeInAddress(Builder $query, string $address): Builder
    {
        return $query->where('address', 'LIKE', "%{$address}%");
    }

    /**
     * Get factory by name.
     */
    public static function findByName(string $name): ?self
    {
        return static::where('factory_name', $name)->first();
    }

    /**
     * Check if the factory has active shipment requests.
     */
    public function hasActiveShipments(): bool
    {
        return $this->shipmentRequests()
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
    }
}