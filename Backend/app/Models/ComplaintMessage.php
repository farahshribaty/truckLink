<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplaintMessage extends Model
{
    protected $fillable = [
        'complaint_id',
        'round_id',
        'sender_id', 
        'sender_type',
        'message', 
        'image', 
        'is_complainant'
    ];

    public function sender() 
    { 
        return $this->morphTo(); 
    }

    public function round() 
    { 
        return $this->belongsTo(ComplaintRound::class); 
    }

    public function complaint() 
    { 
        return $this->belongsTo(Complaint::class); 
    }
}
