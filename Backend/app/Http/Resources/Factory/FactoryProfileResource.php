<?php

namespace App\Http\Resources\Factory;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Http\Resources\Admin\FactoryResource;
use App\Models\FactoryUser;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
       return [
        'user' => [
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
        'verification_message' => $this->getVerificationMessage() ?? null,
        'block_reason' => $this->when($this->account_status === AccountStatus::BLOCKED->value, $this->block_reason),
        'factory_image' => optional($this->factory)->factory_image ?? null,
        'factory' => new FactoryResource($this->whenLoaded('factory')),
        ],
        'addresses' => FactoryAddressResource::collection($this->whenLoaded('addresses')),
        'commercial_records' => FactoryFileResource::collection($this->whenLoaded('commercialRecords')),
        'employees' => FactoryUserResource::collection($this->whenLoaded('employees')),
       ];
    }

    private function getVerificationMessage(): string
    {
        $factory = $this->whenLoaded('factory');
        $commercialRecords = $this->whenLoaded('commercialRecords');

        $isActivated = $factory?->active_status ?? false;
        $isVerified = $this->account_status === AccountStatus::VERIFIED->value;

        return __(
            match (true) {
                $isActivated && $isVerified => 'messages.factory_and_account_verified',
                $this->factory?->files && $this->factory->latestVerificationRequest?->status === RequestStatus::Rejected->value 
                => 'messages.factory_verificationRequest_rejected',
                blank($commercialRecords) || $commercialRecords->isEmpty() => 'messages.upload_commercial_record_required',
                default => 'messages.commercial_record_under_review',
            }
        );
    }
}
