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

    protected $table = 'factories';

    protected $fillable = [
        'user_id',
        'factory_name',
        'factory_image',
        'address',
        'registration_date',
        'active_status',
    ];

    protected $casts = [
        'registration_date' => 'datetime',
        'active_status' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(FactoryUser::class, 'user_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(FactoryAddress::class, 'factory_id');
    }

    public function files(): HasManyThrough
    {
        return $this->hasManyThrough(FactoryFile::class, FactoryUser::class , 'factory_id' , 'factory_user_id');
    }

    public function mainAddress(): HasOne
    {
        return $this->hasOne(FactoryAddress::class, 'factory_id')
                    ->where('is_main', true);
    }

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

    public function shipmentRequests(): HasMany
    {
        return $this->hasMany(ShipmentRequest::class, 'factory_id');
    }

    public function shipments()
    {
        return $this->hasManyThrough(Shipment::class, ShipmentRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active_status', true);
    }

    public function scopeSearchByName(Builder $query, string $search): Builder
    {
        return $query->where('factory_name', 'LIKE', "%{$search}%");
    }

    public static function findByName(string $name): ?self
    {
        return static::where('factory_name', $name)->first();
    }

    public function hasActiveShipments(): bool
    {
        return $this->shipmentRequests()
            ->whereIn('status', ['pending', 'in_progress'])
            ->exists();
    }

    public function activate(): bool
    {
        $this->active_status = true;
        return $this->save();
    }

    public function deactivate(): bool
    {
        $this->active_status = false;
        return $this->save();
    }

    public function verificationRequests()
    {
        return $this->hasMany(VerificationRequest::class);
    }

    public function latestVerificationRequest()
    {
        return $this->hasOne(VerificationRequest::class)->latest();
    }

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