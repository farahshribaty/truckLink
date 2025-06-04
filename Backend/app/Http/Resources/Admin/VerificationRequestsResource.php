<?php

namespace App\Http\Resources\Admin;

use App\Enums\RequestStatus;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VerificationRequestsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
          'id' => $this->id,
          'company_id' => $this->company_id,
          'status' => $this->status,
          'status_text' => __('messages.status_' . RequestStatus::getLabel($this->status)),
          'submitted_at' => $this->submitted_at->diffForHumans(),
          'is_update' => $this->is_update,
          'processed_at' => $this->processed_at?->diffForHumans() ?? __('messages.not_processed'),
          'admin_notes' => $this->admin_notes,
          'ShippingCompany' => new CompanyInfoResource($this->whenLoaded('shippingCompany')),
        ];
    }
}
