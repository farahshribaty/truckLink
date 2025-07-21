<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactoryAddress extends Model
{
    use HasFactory;

    protected $table = 'factory_addresses';

    protected $fillable = [
        'factory_id',
        'city_id',
        'latitude',
        'longitude',
        'address',
        'is_main',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_main' => 'boolean',
    ];

    public function factory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class, 'city_id');
    }

    public function scopeMain($query)
    {
        return $query->where('is_main', true);
    }

    public function setAsMain(): bool
    {
        static::where('factory_id', $this->factory_id)
            ->where('id', '!=', $this->id)
            ->update(['is_main' => false]);
        
        $this->is_main = true;
        return $this->save();
    }
}