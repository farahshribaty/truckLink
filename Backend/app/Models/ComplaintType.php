<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintType extends Model
{
    protected $fillable = ['name_en', 'name_ar' , 'complainant_type'];

    public function complaints()
    {
        return $this->hasMany(Complaint::class, 'type_id');
    }
}
