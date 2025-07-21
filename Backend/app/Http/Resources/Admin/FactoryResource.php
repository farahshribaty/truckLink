<?php

namespace App\Http\Resources\Admin;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Http\Resources\ShippingCompany\ShipmentRequestResource;
use App\Http\Resources\ShippingCompany\ShipmentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;

class FactoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'factory_name' => $this->factory_name,
            'factory_image' => $this->factory_image,
            'registration_date' => $this->registration_date->format('Y-m-d H:m:s'),
            'active_status' => (bool) $this->active_status,
            'orders_number' => $this->shipments_count ?? 0,
            'requests_number' => $this->shipment_requests_count ?? 0,
            'created_at' => $this->created_at->format('Y-m-d H:m:s'),
            'user' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'account_status' => $this->user->account_status,
                    'account_status_label' => AccountStatus::getLabel((int) $this->user->account_status),
                ];}),
            'commercial_records' => $this->whenLoaded('user', function () {
                return FactoryFileResource::collection($this->user->files);
            }),
            'address' =>  FactoryAddressResource::make($this->whenLoaded('mainAddress')),
            'verification_message' => $this->when(request()->routeIs('admin.factories'), 
                $this->getVerificationMessage()
            ),
        ];
        $isRejected = false;
        if (isset($this->id)) {
            $rejection = DB::table('factory_rejections')->where('factory_id', $this->id)->orderBy('rejected_at', 'desc')->first();
            $isRejected = $rejection ? true : false;
        }
        $data['is_rejected'] = $isRejected;
        return $data;
    }
    public function getVerificationMessage(): string
    {
        $isVerified = $this->user->account_status === AccountStatus::VERIFIED->value;
        $isActivated = $this->user->account_status === AccountStatus::ACTIVE->value;

        return __(
            match (true) {
                $isVerified => 'messages.factory_and_account_verified',
                $this->user->files->isEmpty() => 'messages.upload_commercial_record_required',
                // $this->factory?->files && $this->factory?->latestVerificationRequest?->status === RequestStatus::Rejected->value 
                // => 'messages.factory_verificationRequest_rejected',
                $isActivated => 'messages.commercial_record_under_review',
                default => __('messages.account_status_' . strtoupper(AccountStatus::getLabel($this->user->account_status))),
            }
        );
    }
    public function toDashboardArray()
    {
        return [
            'id'           => $this->id,
            'factory_name' => $this->factory_name,
            'email'        => $this->user->email,
            'logo'         => $this->factory_image,
            'created_at'   => $this->created_at?->format('Y-m-d H:m:s'), 
            'phone'        => $this->user->phone,
            'requestsCount'=> $this->requestsCount,
            'ordersCount'  => $this->ordersCount
        ];
    }
}