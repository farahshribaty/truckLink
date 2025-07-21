<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Notifications\ShippingCompanyResetPassword;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingCompanyUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable , CanResetPassword;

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
        'email',
        'phone',
        'user_name',
        'password',
        'account_status',
        'is_company',
        'manager_id'
    ];

    public function deviceTokens()
    {
        return $this->morphMany(DeviceToken::class, 'owner');
    }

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
        'is_company' => 'boolean',
        'password' => 'hashed',

    ];

    //when using broker->sendResetLink(...) will use this custom notification
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ShippingCompanyResetPassword($token));
    }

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
        return $query->where('account_status', AccountStatus::ACTIVE->value);
    }

    /**
     * Scope a query to only include verified users.
     */
    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('account_status', AccountStatus::VERIFIED->value);
    }

    /**
     * Scope a query to only include non-blocked users.
     */
    public function scopeNotBlocked(Builder $query): Builder
    {
        return $query->where('account_status','!=',AccountStatus::BLOCKED->value);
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

    public function employees() : HasMany
    {
        return $this->hasMany(ShippingCompanyUser::class , 'manager_id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(ShippingCompanyUser::class, 'manager_id');
    }

}