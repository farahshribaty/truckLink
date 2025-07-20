<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name_ar',
        'name_en',
    ];

    /**
     * Get all factory addresses in this city.
     */
    public function addresses(): HasMany
    {
        return $this->hasMany(FactoryAddress::class, 'city_id');
    }

    public function branches()
    {
        return $this->hasMany(Branch::class);
    }
}