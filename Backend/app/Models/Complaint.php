<?php

namespace App\Models;

use App\Enums\ComplaintStatus;
use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    protected $fillable = [
        'shipment_id', 'type_id',
        'complainant_id', 'complainant_type',
        'defendant_id', 'defendant_type',
        'description', 'status',
        'current_round_number', 'current_round_start_date', 'suspended_at'
    ];

    protected $casts = [
        'shipment_id' => 'integer',
        'status' => ComplaintStatus::class,
        'current_round_start_date' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    public function type() 
    {
        return $this->belongsTo(ComplaintType::class, 'type_id'); 
    }

    public function shipment() 
    {
        return $this->belongsTo(Shipment::class, 'shipment_id'); 
    }

    public function complainant()
    {
        return $this->morphTo('complainant');
    }

    public function defendant()
    {
        return $this->morphTo('defendant');
    }

    public function rounds() 
    {
        return $this->hasMany(ComplaintRound::class); 
    }

    public function messages() 
    { 
        return $this->hasMany(ComplaintMessage::class); 
    }
    
    public function getComplainantNameAttribute()
    {
        if (!$this->complainant) return null;

        // If Factory, return factory_name
        if ($this->complainant_type === Factory::class) {
            return $this->complainant->factory_name ?? null;
        }

        // If ShippingCompany, return company_name
        if ($this->complainant_type === ShippingCompany::class) {
            return $this->complainant->company_name ?? null;
        }

        return null;
    }

    public function getDefendantNameAttribute()
    {
        if (!$this->defendant) return null;

        if ($this->defendant_type === Factory::class) {
            return $this->defendant->factory_name ?? null;
        }

        if ($this->defendant_type === ShippingCompany::class) {
            return $this->defendant->company_name ?? null;
        }

        return null;
    }

    public function remainingTime(): ?string
    {
        $lastRound = $this->rounds->sortByDesc('round_number')->first();

        if (!$lastRound || !$lastRound->start_date) {
            return null;
        }

        $endTime = \Carbon\Carbon::parse($lastRound->start_date)->addDays(2);
        $now = now();

        if ($now->greaterThanOrEqualTo($endTime)) {
            return '00:00:00'; 
        }

        $diff = $endTime->diff($now);

        return sprintf('%02d:%02d:%02d', $diff->h + $diff->d * 24, $diff->i, $diff->s);
    }

    public function fromCity()
    {
        return $this->shipment?->shipmentRequest?->factoryAddress?->city;
    }

    public function toCity()
    {
        return $this->shipment?->shipmentRequest?->receiverCity;
    }

    public function expectedTime()
    {
        return $this->shipment?->acceptedOffer?->estimated_time;
    }


}
