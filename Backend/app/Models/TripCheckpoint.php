<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TripCheckpoint extends Model
{
    protected $fillable = [
        'trip_id',
        'city_id',
        'completed'
    ];
    
    protected $casts = [
        'completed' => 'boolean',
    ];

    public function trip() : BelongsTo
    {
        return $this->belongsTo(Trip::class , 'trip_id');
    }

    public function city()
    {
        return $this->belongsTo(City::class , 'city_id');
    }
}
