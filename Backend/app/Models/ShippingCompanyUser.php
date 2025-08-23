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
        'manager_id',
        'blocked_until',
        'previous_account_status'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'full_name',
    ];

    protected $casts = [
        'is_company' => 'boolean',
        'password' => 'hashed',
        'blocked_until' => 'datetime'
    ];

    public function deviceTokens()
    {
        return $this->morphMany(DeviceToken::class, 'owner');
    }

    public function routeNotificationForFcm()
    {
        return $this->deviceTokens->pluck('token')->toArray();
    }

    //when using broker->sendResetLink(...) will use this custom notification
    public function sendPasswordResetNotification($token)
    {
        $this->notify(new ShippingCompanyResetPassword($token));
    }

    public function shippingCompany(): HasOne
    {
        return $this->hasOne(ShippingCompany::class, 'shipping_company_user_id');
    }

    public function getShippingCompanyAttribute()
    {
        if ($this->relationLoaded('shippingCompany')) {
            return $this->getRelationValue('shippingCompany');
        }

        $company = ShippingCompany::where('shipping_company_user_id', $this->id)->first();
        if ($company) {
            return $company;
        }

        if ($this->manager) {
            return $this->manager->shippingCompany;
        }

        throw new \Exception('Shipping company ID not found for this user.');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('account_status', AccountStatus::ACTIVE->value);
    }

    public function scopeVerified(Builder $query): Builder
    {
        return $query->where('account_status', AccountStatus::VERIFIED->value);
    }

    public function scopeNotBlocked(Builder $query): Builder
    {
        return $query->where('account_status','!=',AccountStatus::BLOCKED->value);
    }

    public function scopeIsCompanyRep(Builder $query): Builder
    {
        return $query->where('is_company', true);
    }

    public static function findByUsername(string $username): ?self
    {
        return static::where('user_name', $username)->first();
    }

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

    public function isVerified(): bool
    {
        return $this->account_status === AccountStatus::VERIFIED->value;
    }
}