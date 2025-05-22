<?php

namespace App\Http\Resources;

use App\Enums\ClarificationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClarificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'shipping_company_id' => $this->shipping_company_id,
            'question' => $this->question,
            'answer' => $this->answer,
            'image' => $this->image,
            'status' =>  $this->status,
            'status_text' => ClarificationStatus::getLabel($this->status),
            'answered_at' => $this->answered_at,
            'created_at' => date_format($this->created_at , 'Y-m-d H:i:s'),
        ];
    }
}
