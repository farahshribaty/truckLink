<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Request;
use App\Enums\RequestStatus;
use App\Enums\ShippingType;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use App\Http\Resources\ShippingCompany\InvoiceResource;
use App\Models\Branch;

class FactoryOfferResource extends JsonResource
{

    public function toArray(Request $request): array
    {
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
            'receiver_branch_ids' => $this->receiver_branch_ids,
            'receiver_branches' => $receiverBranches->map(fn($branch) => $branch?->location)->all(),
            'receiver_branches_phones' => $receiverBranches->map(fn($branch) => $branch?->phone)->all(),
            'delivery_branch_id' => $this->delivery_branch_id,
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
}