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
        // 'contact_person',
        'address',
        'registration_date',
        'active_status',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'registration_date' => 'datetime',
        'active_status' => 'boolean',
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
     * Get the user that owns the factory (admin user).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(FactoryUser::class, 'user_id');
    }

    /**
     * Get all addresses for this factory.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(FactoryAddress::class, 'factory_id');
    }

    /**
     * Get the main address for this factory.
     */
    public function mainAddress()
    {
        return $this->hasOne(FactoryAddress::class, 'factory_id')->where('is_main', true);
    }

    /**
     * Get all users (employees) associated with this factory.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(FactoryUser::class, 'factory_id')
                    ->where('is_admin', false);
    }
    public function admin(): BelongsTo
    {
        return $this->belongsTo(FactoryUser::class, 'user_id')
                    ->where('is_admin', true);
    }





    

    /**
     * Scope a query to include only active factories.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active_status', true);
    }

    /**
     * Scope a query to search factories by name.
     */
    public function scopeSearchByName(Builder $query, string $search): Builder
    {
        return $query->where('factory_name', 'LIKE', "%{$search}%");
    }

    /**
     * Get factory by name.
     */
    public static function findByName(string $name): ?self
    {
        return static::where('factory_name', $name)->first();
    }
/**
 * Get contact details attribute.
 *
 * @return string
 */
public function getContactDetailsAttribute(): string
{
    $admin = $this->user;
    
    $details = [
        'name' => $admin ? $admin->first_name . ' ' . $admin->last_name : null,
        'phone' => $admin ? $admin->phone : null,
        'email' => $admin ? $admin->email : null
    ];
    
    return json_encode($details);
}
    /**
     * Check if the factory has active shipments.
     */
    public function hasActiveShipments(): bool
    {
        return $this->shipmentRequests()
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
    }

    /**
     * Set factory as active.
     */
    public function activate(): bool
    {
        $this->active_status = true;
        return $this->save();
    }

    /**
     * Set factory as inactive.
     */
    public function deactivate(): bool
    {
        $this->active_status = false;
        return $this->save();
    }
}