<?php

namespace App\Http\Resources\Factory;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Http\Resources\Admin\FactoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'full_name' => $this->full_name,
            'user_name' => $this->user_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_admin' => (bool) $this->is_admin,
            'is_factory' => (bool) $this->is_factory,
            
            'account_status' => $this->account_status,
            'account_status_label' => $this->account_status_label,
        
            // 'block_reason' => $this->when($is_blocked, $this->block_reason),
            'factory_id' => $this->when($this->factory_id, $this->factory_id),
            'factory' => FactoryResource::make($this->whenLoaded('factory')),
            'verification_message' => $this->getVerificationMessage()
        ];
    }
    public function getVerificationMessage(): string
    {
        $isVerified = $this->account_status === AccountStatus::VERIFIED->value;
        $isActivated = $this->account_status === AccountStatus::ACTIVE->value;
        $isRejected = $this->factory?->latestVerificationRequest?->status === RequestStatus::Rejected->value;

        return __(
            match (true) {
                $isVerified => 'messages.factory_and_account_verified',
                $isRejected => 'messages.factory_verificationRequest_rejected',
                blank($this->factory?->files) || $this->factory?->files->isEmpty() => 'messages.upload_commercial_record_required',
                $isActivated => 'messages.commercial_record_under_review',
                default => __('messages.account_status_' . strtoupper(AccountStatus::getLabel($this->account_status))),
            }
        );
    }
}