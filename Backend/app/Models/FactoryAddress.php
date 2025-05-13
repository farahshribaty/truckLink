<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactoryAddress extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'factory_addresses';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'factory_id',
        'city_id',
        'latitude',
        'longitude',
        'address',
        'is_main',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_main' => 'boolean',
    ];

    /**
     * Get the factory that owns the address.
     */
    public function ownedFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    /**
     * Get the city that has this address.
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    /**
     * Scope a query to only include main addresses.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeMain($query)
    {
        return $query->where('is_main', true);
    }

    /**
     * Make this address the main address for the factory.
     * 
     * @return bool
     */
    public function setAsMain(): bool
    {
        // First, set all other addresses for this factory to non-main
        static::where('factory_id', $this->factory_id)
            ->where('id', '!=', $this->id)
            ->update(['is_main' => false]);
        
        // Then set this one to main
        $this->is_main = true;
        return $this->save();
    }
}