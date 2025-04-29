<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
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
        'factory_id',
        'first_name',
        'last_name',
        'phone',
        'location',
        'user_name',
        'email',
        'password',
        'is_active',
        'is_admin',
        'is_verified',
        'is_blocked',
        'is_factory',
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
        'is_factory' => 'boolean',
        'password' => 'hashed',
    ];

      /**
     * Get the factory this user belongs to (if they're an employee)
     */
    public function employeeOf()    
    {
        return $this->belongsTo(Factory::class, 'factory_id');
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
     * Get the user's full name.
     */
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    /**
     * Scope a query to only include active users.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include verified users.
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope a query to only include non-blocked users.
     */
    public function scopeNotBlocked($query)
    {
        return $query->where(function ($query) {
            $query->whereNull('is_blocked')
                ->orWhere('is_blocked', '!=', 'true');
        });
    }

    /**
     * Scope a query to only include factory users.
     */
    public function scopeFactoryType($query)
    {
        return $query->where('is_factory', true);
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