<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TripStatusLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'city_id',
        'checkpoint_id',
        'status',
        'lat',
        'long',
        'device_id',
        'changed_by',
        'note',
    ];

    protected $casts = [
        'lat' => 'float',
        'long' => 'float',
    ];
    
    public function trip()
    {
        return $this->belongsTo(Trip::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function checkpoint()
    {
        return $this->belongsTo(TripCheckpoint::class);
    }
}
