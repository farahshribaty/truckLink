<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class VerificationRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'factory_id',
        'company_id',
        'status',
        'submitted_at',
        'is_update',
        'processed_at',
        'admin_notes'
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_update' => 'boolean',
        'submitted_at' => 'datetime',
        'processed_at' => 'datetime',
    ];

    /**
     * Get the factory that owns the verification request.
     */
    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class , 'factory_id');
    }

    public function shippingCompany(): BelongsTo
    {
        return $this->belongsTo(ShippingCompany::class ,'company_id' , 'id');
    }

    /**
     * Scope a query to only include pending verification requests.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopePending($query)
    {
        return $query->where('status', RequestStatus::Pending->value);
    }

    /**
     * Scope a query to only include commercial record updates.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeCommercialUpdates($query)
    {
        return $query->where('is_update', true);
    }
    
    /**
     * Scope a query to only include initial verification requests.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeInitialVerifications($query)
    {
        return $query->where('is_update', false);
    }
    
    /**
     * Check if the request is pending.
     *
     * @return bool
     */
    public function isPending(): bool
    {
        return $this->status === RequestStatus::Pending;
    }
    
    /**
     * Check if the request was accepted.
     *
     * @return bool
     */
    public function isAccepted(): bool
    {
        return $this->status === RequestStatus::Accepted;
    }
    
    /**
     * Check if the request was rejected.
     *
     * @return bool
     */
    public function isRejected(): bool
    {
        return $this->status === RequestStatus::Rejected;
    }
}