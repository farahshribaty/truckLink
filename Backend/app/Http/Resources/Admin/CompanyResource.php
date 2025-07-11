<?php

namespace App\Http\Resources\Admin;

use App\Enums\AccountStatus;
use App\Http\Resources\ShippingCompany\BranchResource;
use App\Http\Resources\ShippingCompany\FileResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource['id'],
            'company_name' => $this->resource['company_name'],
            'company_email' => $this->resource['company_email'],
            'company_image' => $this->company_image ? $this->company_image : null,
            'cover_image' => $this->cover_image ?  $this->cover_image : null,
            'description' => $this->resource['description'],
            'founding_date' => $this->resource['founding_date'],
            'orders_number' => $this->shipments_number ?? 0,
            'offers_number' => $this->offers_number ?? 0,
            'average_rating' => round($this->averageRating(), 1) ?? 0.0,
            'rating_count' => $this->shipmentRatings()->count(),
            'account_status' => $this->user->account_status,
            'account_status_text' => AccountStatus::getLabel((int)$this->user->account_status),
            'branches' => BranchResource::collection($this->whenLoaded('branches')),
            'files' => FileResource::collection($this->whenLoaded('files')),
            'verification_message' => $this->when(request()->routeIs('admin.companies'), 
            $this->getVerificationMessage()
            ),
        ];
        
        
    }
    public function getVerificationMessage(): string
    {
        $user = $this->user;
        $isVerified = $user->account_status === AccountStatus::VERIFIED->value;

        return __(
            match (true) {
                $isVerified => 'messages.company_account_verified',
                $this->files->isEmpty() => 'messages.company_upload_commercial_record_required',
                default => 'messages.company_commercial_record_under_review',
            }
        );
    }
}
