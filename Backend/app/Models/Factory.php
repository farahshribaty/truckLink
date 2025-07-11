<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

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
        'factory_image',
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

    public function files(): HasManyThrough
    {
        return $this->hasManyThrough(FactoryFile::class, FactoryUser::class , 'factory_id' , 'factory_user_id');
    }

    /**
     * Get the main address for this factory.
     */
    public function mainAddress(): HasOne
    {
        return $this->hasOne(FactoryAddress::class, 'factory_id')
                    ->where('is_main', true);
    }

    /**
     * Get all users (employees) associated with this factory.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(FactoryUser::class, 'factory_id')
                    ->where('is_admin', false);
    }

    /**
     * Get the admin of this factory.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(FactoryUser::class, 'user_id')
                    ->where('is_admin', true);
    }

    /**
     * Get shipment requests for this factory.
     */
    public function shipmentRequests(): HasMany
    {
        return $this->hasMany(ShipmentRequest::class, 'factory_id');
    }

    public function shipments()
    {
        return $this->hasManyThrough(Shipment::class, ShipmentRequest::class);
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

    /**
     * Get the verification requests for the factory.
     */
    public function verificationRequests()
    {
        return $this->hasMany(VerificationRequest::class);
    }

    /**
     * Get the latest verification request for the factory.
     */
    public function latestVerificationRequest()
    {
        return $this->hasOne(VerificationRequest::class)->latest();
    }

    /**
     * Get the latest pending verification request.
     */
    public function pendingVerificationRequest()
    {
        return $this->hasOne(VerificationRequest::class)
            ->where('status', RequestStatus::Pending->value)
            ->latest();
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }
}