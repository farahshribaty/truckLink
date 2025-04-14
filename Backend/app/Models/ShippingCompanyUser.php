<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Illuminate\Database\Eloquent\Builder;

class ShippingCompanyUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'shipping_company_users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'location',
        'user_name',
        'password',
        'is_active',
        'is_verified',
        'is_blocked',
        'is_company',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'full_name',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
        'is_verified' => 'boolean',
        'is_company' => 'boolean',
        'password' => 'hashed',
    ];

    /**
     * Get the shipping company associated with the user.
     */
    public function shippingCompany(): HasOne
    {
        return $this->hasOne(ShippingCompany::class, 'shipping_company_user_id');
    }

    /**
     * Get the user's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include verified users.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope a query to only include non-blocked users.
     */
    public function scopeNotBlocked(Builder $query): Builder
    {
        return $query->where(function ($query) {
            $query->whereNull('is_blocked')
                ->orWhere('is_blocked', '!=', 'true');
        });
    }

    /**
     * Scope a query to include only shipping company representatives.
     */
    public function scopeIsCompanyRep(Builder $query): Builder
    {
        return $query->where('is_company', true);
    }

    /**
     * Find user by username
     */
    public static function findByUsername(string $username): ?self
    {
        return static::where('user_name', $username)->first();
    }

    /**
     * Find user by phone number
     */
    public static function findByPhone(string $phone): ?self
    {
        return static::where('phone', $phone)->first();
    }

    /**
     * Customize the token model
     */
    public function createToken(string $name, array $abilities = ['*'])
    {
        if (app()->bound(PersonalAccessToken::class)) {
            return $this->createTokenUsingPersonalAccessToken($name, $abilities);
        }

        return $this->createTokenUsingPassport($name, $abilities);
    }
}