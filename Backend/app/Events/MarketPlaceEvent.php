<?php

namespace App\Events;

use App\Enums\ShippingType;
use App\Models\ShipmentRequest;
use Illuminate\Broadcasting\Channel;
use Illuminate\Queue\SerializesModels;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

class MarketPlaceEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $data;

    public function __construct(ShipmentRequest $shipment, protected ?int $shippingCompanyId = null)
    {
        $this->data = [
            'id' => $shipment->id,
            'factoryName' => $shipment->factory->factory_name,
            'factoryImage' => $shipment->factory->factory_image,
            'createdAt' => $shipment->created_at->format('Y-m-d H:i:s'),
            'fromCity' => CityResource::make($shipment?->factoryAddress?->city),
            'toCity' => CityResource::make($shipment?->receiverCity),
            'shippingType' => ShippingType::getLabel($shipment->shipping_type),
            'instantDelivery' => $shipment->is_express,
        ];

        $this->shippingCompanyId = $shippingCompanyId;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('marketPlace.shipping.'.$this->shippingCompanyId),
            new Channel('market-place.factory'), 
            new Channel('market-place.admin'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'shipment-request.created';
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
