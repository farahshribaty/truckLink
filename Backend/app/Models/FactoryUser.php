<?php

namespace App\Models;

use App\Enums\AccountStatus;
use App\Enums\FileType;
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
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The table associated with the model.
     */
    protected $table = 'factory_users';
    
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'phone',
        'user_name',
        'email',
        'password',
        'account_status',
        'block_reason',
        'is_admin',
        'is_factory',
        'factory_id'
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
        'account_status_label',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'is_factory' => 'boolean',
        'account_status' => 'integer',
    ];

    public function deviceTokens()
    {
        return $this->morphMany(DeviceToken::class, 'owner');
    }
    /**
     * Get the factory this user belongs to (if they're an employee)
     */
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
    
    /**
     * Get the factory this user owns (if they're an admin)
     */
    public function factory(): HasOne
    {
        return $this->hasOne(Factory::class, 'user_id');
    }

    /**
     * Determine if this user is an employee of a specific factory
     */
    public function belongsToFactory(int $factoryId): bool
    {
        return $this->factory_id === $factoryId;
    }

    /**
     * Determine if this user is associated with a factory (either as admin or employee)
     */
    public function isAssociatedWithFactory(int $factoryId): bool
    {
        // Check if user is an admin of this factory
        if ($this->is_admin && $this->factory && $this->factory->id === $factoryId) {
            return true;
        }
        
        // Check if user is an employee of this factory
        return $this->factory_id === $factoryId;
    }

    /**
     * Get the files for the factory user.
     */
    public function files(): HasMany
    {
        return $this->hasMany(FactoryFile::class, 'factory_user_id');
    }

    /**
     * Get the commercial records for the factory user.
     */
    public function commercialRecords(): HasMany
    {
        return $this->hasMany(FactoryFile::class, 'factory_user_id')
            ->where('file_type', FileType::Commercial_Register->value)
            ->orderBy('created_at', 'desc');
    }

    /**
     * Get the verification requests for the factory.
     */
    public function verificationRequests()
    {
        if ($this->factory) {
            return DB::table('verification_requests')
                ->where('factory_id', $this->factory->id)
                ->orderBy('created_at', 'desc');
        }
        
        return null;
    }

    /**
     * Get the latest verification request for the factory.
     */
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

    /**
     * Get the user's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Get the account status label.
     */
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

    /**
     * Check if account status is pending verification.
     */
    public function isPendingVerification(): bool
    {
        return $this->account_status === AccountStatus::PENDING->value;
    }

    /**
     * Check if account is verified.
     */
    public function isVerified(): bool
    {
        return $this->account_status === AccountStatus::VERIFIED->value;
    }

    /**
     * Check if account is active.
     */
    public function isActive(): bool
    {
        return $this->account_status === AccountStatus::ACTIVE->value || 
               $this->account_status === AccountStatus::VERIFIED->value;
    }

    /**
     * Check if account is blocked.
     */
    public function isBlocked(): bool
    {
        return $this->account_status === AccountStatus::BLOCKED->value;
    }

    /**
     * Set account status to pending.
     */
    public function setStatusPending(): bool
    {
        $this->account_status = AccountStatus::PENDING->value;
        return $this->save();
    }

    /**
     * Set account status to active.
     */
    public function setStatusActive(): bool
    {
        $this->account_status = AccountStatus::ACTIVE->value;
        return $this->save();
    }

    /**
     * Set account status to verified.
     */
    public function setStatusVerified(): bool
    {
        $this->account_status = AccountStatus::VERIFIED->value;
        return $this->save();
    }

    /**
     * Set account status to blocked.
     */
    public function setStatusBlocked(string $reason = null): bool
    {
        $this->account_status = AccountStatus::BLOCKED->value;
        $this->block_reason = $reason;
        return $this->save();
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->whereIn('account_status', [
            AccountStatus::ACTIVE->value, 
            AccountStatus::VERIFIED->value
        ]);
    }

    /**
     * Scope a query to only include verified users.
     */
    public function scopeVerified($query)
    {
        return $query->where('account_status', AccountStatus::VERIFIED->value);
    }

    /**
     * Scope a query to only include non-blocked users.
     */
    public function scopeNotBlocked($query)
    {
        return $query->where('account_status', '!=', AccountStatus::BLOCKED->value);
    }

    /**
     * Scope a query to only include factory users.
     */
    public function scopeFactoryType($query)
    {
        return $query->where('is_factory', true);
    }
    
    /**
     * Scope a query to only include pending verification users.
     */
    public function scopePendingVerification($query)
    {
        return $query->where('account_status', AccountStatus::PENDING->value);
    }

    /**
     * Find user by username
     */
    public static function findByUsername(string $username): ?self
    {
        return static::where('user_name', $username)->first();
    }

    /**
     * Customize the token model
     */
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