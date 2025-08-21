<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Notifications\FactoryResetPassword;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class FactoryUser extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, CanResetPassword;

    protected $table = 'factory_users';
    
    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'user_name',
        'email',
        'password',
        'account_status',
        'blocked_until',
        'block_reason',
        'is_admin',
        'is_factory',
        'factory_id',
        'previous_account_status'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'full_name',
        'account_status_label',
    ];

    protected $casts = [
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'is_factory' => 'boolean',
        'account_status' => 'integer',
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
        $this->notify(new FactoryResetPassword($token));
    }

    public function employeeOf(): BelongsTo    
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function employees()
    {
        return $this->hasMany(self::class, 'factory_id', 'id')
                    ->where('is_admin', false);
    }

    public function addresses()
    {
        return $this->hasManyThrough(FactoryAddress::class,Factory::class,'id','factory_id');
    }
    
    public function factory(): HasOne
    {
        return $this->hasOne(Factory::class, 'user_id');
    }

    public function belongsToFactory(int $factoryId): bool
    {
        return $this->factory_id === $factoryId;
    }

    public function isAssociatedWithFactory(int $factoryId): bool
    {
        if ($this->is_admin && $this->factory && $this->factory->id === $factoryId) {
            return true;
        }
        
        return $this->factory_id === $factoryId;
    }

    public function files(): HasMany
    {
        return $this->hasMany(FactoryFile::class, 'factory_user_id');
    }

    public function commercialRecords(): HasMany
    {
        return $this->hasMany(FactoryFile::class, 'factory_user_id')
            ->where('file_type', FileType::Commercial_Register->value)
            ->orderBy('created_at', 'desc');
    }

    public function verificationRequests()
    {
        if ($this->factory) {
            return DB::table('verification_requests')
                ->where('factory_id', $this->factory->id)
                ->orderBy('created_at', 'desc');
        }
        
        return null;
    }

    public function latestVerificationRequest()
    {
        if ($this->factory) {
            return DB::table('verification_requests')
                ->where('factory_id', $this->factory->id)
                ->orderBy('created_at', 'desc')
                ->first();
        }
        
        return null;
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getAccountStatusLabelAttribute(): string
    {
        if (!isset($this->account_status)) {
            return AccountStatus::PENDING->label();
        }
        
        try {
            return AccountStatus::from($this->account_status)->label();
        } catch (\ValueError $e) {
            return 'Unknown';
        }
    }

    public function isPendingVerification(): bool
    {
        return $this->account_status === AccountStatus::PENDING->value;
    }

    public function isVerified(): bool
    {
        return $this->account_status === AccountStatus::VERIFIED->value;
    }

    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::ACTIVE->value || 
               $this->account_status === AccountStatus::VERIFIED->value;
    }

    public function isBlocked(): bool
    {
        return $this->account_status === AccountStatus::BLOCKED->value;
    }

    public function setStatusPending(): bool
    {
        $this->account_status = AccountStatus::PENDING->value;
        return $this->save();
    }

    public function setStatusActive(): bool
    {
        $this->account_status = AccountStatus::ACTIVE->value;
        return $this->save();
    }

    public function setStatusVerified(): bool
    {
        $this->account_status = AccountStatus::VERIFIED->value;
        return $this->save();
    }

    public function setStatusBlocked(string $reason = null): bool
    {
        $this->account_status = AccountStatus::BLOCKED->value;
        $this->block_reason = $reason;
        return $this->save();
    }

    public function scopeActive($query)
    {
        return $query->whereIn('account_status', [
            AccountStatus::ACTIVE->value, 
            AccountStatus::VERIFIED->value
        ]);
    }

    public function scopeVerified($query)
    {
        return $query->where('account_status', AccountStatus::VERIFIED->value);
    }

    public function scopeNotBlocked($query)
    {
        return $query->where('account_status', '!=', AccountStatus::BLOCKED->value);
    }

    public function scopeFactoryType($query)
    {
        return $query->where('is_factory', true);
    }
    
    public function scopePendingVerification($query)
    {
        return $query->where('account_status', AccountStatus::PENDING->value);
    }

    public static function findByUsername(string $username): ?self
    {
        return static::where('user_name', $username)->first();
    }

    protected function createTokenUsingPassport(string $name, array $abilities = ['*'])
    {
        $token = $this->tokens()->create([
            'name' => $name,
            'token' => Str::random(40),
            'abilities' => $abilities,
        ]);
    
        return new \Laravel\Passport\Token([
            'id' => $token->id,
            'user_id' => $this->id,
            'client_id' => $token->client_id,
            'name' => $token->name,
            'scopes' => $token->abilities,
            'revoked' => false,
        ]);
    }
}