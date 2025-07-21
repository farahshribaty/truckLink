<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model
{
    protected $fillable = ['token', 'platform' , 'device_id'];

    public function owner()
    {
        return $this->morphTo();
    }
}
