<?php

namespace App\Http\Resources\ShippingCompany;

use App\Models\Branch;
use App\Enums\ShippingType;
use App\Enums\RequestStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShippingOfferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->isDetailsRoute($request)) {
            $receiverBranches = Branch::whereIn('id', $this->receiver_branch_ids ?? [])->get(); 
            $deliveryBranch = Branch::find($this->delivery_branch_id);
            return [
                'id' => $this->id,
                'shipment_request_id' => $this->shipment_request_id,
                'shipping_company_id' => $this->shipping_company_id,
                'estimated_cost' => $this->estimated_cost,
                'estimated_time' => $this->estimated_time?->format('Y-m-d H:m:s'),
                'status' => $this->status,
                'status_text' => RequestStatus::getLabel((int)$this->status),
                'valid_until' => $this->valid_until?->format('Y-m-d H:m:s'),
                'notes' => $this->notes,
                'receiver_city_id' => optional($receiverBranches->first())->city_id,
                'receiver_branch_ids' => $this->receiver_branch_ids,
                'receiver_branches' => $receiverBranches->map(fn($branch) => $branch?->location)->all(),
                'receiver_branches_phones' => $receiverBranches->map(fn($branch) => $branch?->phone)->all(),
                'delivery_branch_id' => $this->delivery_branch_id,
                'delivery_city_id' => $deliveryBranch?->city_id,
                'delivery_branch_name' => $deliveryBranch?->location,
                'delivery_branch_phone' => $deliveryBranch?->phone,
                'created_at' => $this->created_at->diffForHumans(),
                'updated_at' => $this->updated_at->diffForHumans(),
                'is_expired' => $this->valid_until ? now()->gt($this->valid_until) : false,
                'shipping_company' => [
                    'company_name' => $this->shippingCompany->company_name,
                    'company_image' => $this->shippingCompany->company_image,
                ],
                'Request_shipping_type' => ShippingType::getLabel((int)$this->shipmentRequest->shipping_type),
                'invoice' => InvoiceResource::make($this->whenLoaded('invoice')),
            ];
        }
        return [
            'estimated_cost' => $this->estimated_cost,
            'estimated_time' => $this->estimated_time?->format('Y-m-d H:m:s'),
        ];
    }
    private function isDetailsRoute(): bool
    {
        return data_get($this->additional, 'withDetails', false);
    }
}
