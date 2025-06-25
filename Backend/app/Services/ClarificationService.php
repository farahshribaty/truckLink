<?php

namespace App\Services;

use App\Models\Clarification;
use App\Models\ClarificationReply;
use App\Http\Resources\Factory\ClarificationReplyResource;
use App\Http\Resources\ShippingCompany\ClarificationResource;
use App\Models\ShipmentRequest;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ClarificationService
{
    public function store(array $data): Clarification
    {
        if (isset($data['image'])) {
            $data['image'] = $data['image']->store('clarifications', 'public');
        }

        $data['shipping_company_id'] = auth('shipping')->id();
        return Clarification::create($data);
    }

    public function getByShipmentRequest($shipmentRequestId)
    {
        if (!ShipmentRequest::where('id', $shipmentRequestId)->exists()) {
            throw new ModelNotFoundException(__('messages.shipment_request_not_found'));
        }
        
        $clarifications = Clarification::where('shipment_request_id', $shipmentRequestId)
        ->orderBy('created_at', 'asc')->with('shippingCompany:id,company_name,company_image')
        ->get()
        ->map(function ($clarification) {
            return array_merge(
                (new ClarificationResource($clarification))->toArray(request()),
                [
                    'type' => 'clarification',
                    'timestamp' => $clarification->created_at->format('Y-m-d H:i:s'),
                ]
            );
        });

        $replies = ClarificationReply::where('shipment_request_id', $shipmentRequestId)
            ->with('factory:id,factory_name,factory_image')
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($reply) {
                return array_merge(
                    (new ClarificationReplyResource($reply))->toArray(request()),
                    [
                        'type' => 'reply',
                        'timestamp' => $reply->created_at->format('Y-m-d H:i:s'),
                    ]
                );
            });

        $clarifications = collect($clarifications);
        $replies = collect($replies);
    
        $timeline = $clarifications->merge($replies)->sortBy('timestamp')->values();
    
        return $timeline;
    }

    public function submit(array $data , int $factory_id): ClarificationReply
    {
        if (isset($data['image'])) {
            $data['image'] = $data['image']->store('clarifications', 'public');
        }
        $data['factory_id'] = $factory_id;
        $data['replied_at'] = now();
        return ClarificationReply::create($data);
    }

}