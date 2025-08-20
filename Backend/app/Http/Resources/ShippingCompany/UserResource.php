<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    
    public function toArray($request)
    {
        $company = $this->shippingCompany ?? $this->manager->shippingCompany;

        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' =>  $this->last_name,
            'full_name'    => $this->first_name . ' ' . $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'user_name' => $this->user_name,
            'account_status' => $this->account_status,
            'account_status_text' => AccountStatus::getLabel((int)$this->account_status),
            'blocked_until' => $this->blocked_until?->format('Y-m-d H:m:s') ?? null,
            'verification_message' => $this->getVerificationMessage(),
            'shipping_company' => new CompanyInfoResource($company),
        ];
    }
    public function getVerificationMessage(): string
    {
        $isVerified = $this->account_status === AccountStatus::VERIFIED->value;
        $isSuspended = $this->account_status === AccountStatus::SUSPENDED->value;
        return __(
            match (true) {
                $isVerified => 'messages.company_account_verified',
                $isSuspended => $this->blocked_until
                ? __('messages.company_account_suspended_until', [
                    'date' => $this->blocked_until->format('Y-m-d H:i:s')]): __('messages.company_account_suspended'),
                $this->shippingCompany?->files->isEmpty() => 'messages.company_upload_commercial_record_required',
                $this->shippingCompany?->files && $this->shippingCompany?->verificationRequest?->status === RequestStatus::Rejected->value 
                => 'messages.company_verificationRequest_rejected',
                default => 'messages.company_commercial_record_under_review',
            }
        );
    }

}
