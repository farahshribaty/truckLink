<?php

namespace App\Http\Resources\Admin;

use App\Enums\AccountStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FactoryDetailsResource extends JsonResource
{   
    public function toArray(Request $request): array
    {
        $user = $this->user;

        return [
            'user' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'full_name' => $user->full_name,
                'user_name' => $user->user_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'is_admin' => (bool) $user->is_admin,
                'is_factory' => (bool) $user->is_factory,
                'account_status' => $user->account_status,
                'account_status_label' => $user->account_status_label,
                'verification_message' => $this->getVerificationMessage($user),
                'factory' => new FactoryResource($this),
            ],
            'addresses' => FactoryAddressResource::collection($this->addresses),
            'commercial_records' => FactoryFileResource::collection($user->files),
            'employees' => FactoryUserResource::collection($this->employees),
        ];
    }

    protected function getVerificationMessage($user): string
    {
        $isActivated = $this->active_status;
        $isVerified = $user->account_status === AccountStatus::VERIFIED->value;

        return __(
            match (true) {
                $isActivated && $isVerified => 'messages.factory_and_account_verified',
                $user->files->isEmpty() => 'messages.upload_commercial_record_required',
                default => 'messages.commercial_record_under_review',
            }
        );
    }
}
