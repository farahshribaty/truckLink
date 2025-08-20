<?php

namespace App\Http\Resources\Admin;

use App\Enums\AccountStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryDetailsResource extends JsonResource
{   
    public function toArray(Request $request): array
    {
        $user = $this->user ?? $this;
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
            'verification_message' => $this->getVerificationMessage($user) ?? null,
            'block_reason' => $this->when($this->account_status === AccountStatus::BLOCKED->value, $this->block_reason),
            'factory_image' => optional($this->factory)->factory_image ?? null,
            'factory' => new FactoryResource($this->whenLoaded('factory')),
        ],
        'addresses' => FactoryAddressResource::collection($this->whenLoaded('addresses')),
        'commercial_records' => FactoryFileResource::collection($this->whenLoaded('commercialRecords')),
        'employees' => FactoryUserResource::collection($this->whenLoaded('employees')),
       ];
    }

    protected function getVerificationMessage($user): string
    {
        if (!$user) {
            return __('messages.upload_commercial_record_required');
        }
    
        $isActivated = $this->active_status ?? $user->factory?->active_status;
        $isVerified = $user->account_status === AccountStatus::VERIFIED->value;
        $isSuspended = $user->account_status === AccountStatus::SUSPENDED->value;
        if ($isSuspended) {
            return __('messages.factory_account_suspended_until', [
                'date' => $user->blocked_until->format('Y-m-d H:i:s'),
            ]);
        }

        return __(
            match (true) {
                $isActivated && $isVerified => 'messages.factory_and_account_verified',
                $isSuspended => 'messages.factory_account_suspended',
                $user->files->isEmpty() => 'messages.upload_commercial_record_required',
                default => 'messages.commercial_record_under_review',
            }
        );
    }
}
