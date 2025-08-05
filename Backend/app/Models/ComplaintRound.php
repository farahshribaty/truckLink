<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintRound extends Model
{
    protected $fillable = ['complaint_id', 'round_number', 'start_date', 'end_date'];
    protected $casts = [ 
        'start_date' => 'datetime',
        'end_date' => 'datetime',
    ];
    public function complaint() 
    { 
        return $this->belongsTo(Complaint::class); 
    }

    public function messages() 
    {
        return $this->hasMany(ComplaintMessage::class, 'round_id'); 
    }
}
