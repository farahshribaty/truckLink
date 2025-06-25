<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClarificationReply extends Model
{
    protected $fillable = [
        'factory_id',
        'shipment_request_id',
        'reply',
        'image',
        'replied_at',
    ];

    protected $casts = [
        'shipment_request_id' => 'integer',
        'replied_at' => 'datetime',
    ];

    public function shipmentRequest()
    {
        return $this->belongsTo(ShipmentRequest::class , 'shipment_request_id');
    }
    public function factory()
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }
}
