<?php

namespace App\Services;

use App\Models\Clarification;
use App\Models\ClarificationReply;
use App\Http\Resources\Factory\ClarificationReplyResource;
use App\Http\Resources\ShippingCompany\ClarificationResource;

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
        $clarifications = Clarification::where('shipment_request_id', $shipmentRequestId)
        ->orderBy('created_at', 'asc')
        ->get()
        ->map(function ($clarification) {
            return [
                'type' => 'clarification',
                'data' => new ClarificationResource($clarification),
                'timestamp' => $clarification->created_at,
            ];
        });

        $replies = ClarificationReply::where('shipment_request_id', $shipmentRequestId)
        ->orderBy('created_at', 'asc')
        ->get()
        ->map(function ($reply) {
            return [
                'type' => 'reply',
                'data' => new ClarificationReplyResource($reply),
                'timestamp' => $reply->created_at,
            ];
        });

        $timeline = $clarifications->merge($replies)->sortBy('timestamp')->values();

        return $timeline;
    }

    public function submit(array $data): ClarificationReply
    {
        if (isset($data['image'])) {
            $data['image'] = $data['image']->store('clarifications', 'public');
        }
        $data['replied_at'] = now();
        return ClarificationReply::create($data);
    }

}