<?php

namespace App\Http\Resources\ShippingCompany;

use App\Enums\ShippingType;
use App\Enums\InvoiceStatus;
use Illuminate\Http\Request;
use App\Enums\ShipmentStatus;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentResource extends JsonResource
{
    protected bool $withDetails = false;

    public function withDetails(bool $value = true): static
    {
        $this->withDetails = $value;
        return $this;
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'shipping_company_id' => $this->shipping_company_id,
            'tracking_code' => $this->tracking_code,
            'total_weight' => $this->total_weight ?? $this->shipmentRequest?->items->sum('weight') ?? 0,
            'total_volume' => $this->total_volume ?? $this->shipmentRequest?->items->sum('volume') ?? 0,
            'payment_status' => $this->payment_status,
            'shipment_status' => $this->shipment_status,
            'shipment_status_text' => ShipmentStatus::getLabel($this->shipment_status->value),
            'delivered_at' => $this->delivered_at?->format('Y-m-d H:m:s'), 
            'is_late' => $this->isLate(),
            'trip_id' => $this->trip_id,
            'created_at' => $this->created_at?->format('Y-m-d H:m:s'),
            'shipment_request' => ShipmentRequestResource::make($this->whenLoaded('shipmentRequest'))->additional(['withDetails' => $this->withDetails]),
            'offer' => ShippingOfferResource::make($this->whenLoaded('acceptedOffer'))->additional(['withDetails' => $this->withDetails]),
            'invoice' => InvoiceResource::make($this->whenLoaded('invoice'))->additional(['withDetails' => $this->withDetails]),
            'average_rating' => $this->averageRating(),
        ];
    }
    protected function isLate(): bool
    {
        $expectedDelivery = optional($this->acceptedOffer)->estimated_time;
        if (!$expectedDelivery) return false;
    
        return is_null($this->delivered_at) && now()->timezone('UTC')->greaterThan($expectedDelivery->timezone('UTC'));
    }
    
    public function toDashboardArray(): array
    {
        $shipmentRequest = $this->shipmentRequest;

        $fromCity = $shipmentRequest?->factoryAddress?->city;
        $toCity = $shipmentRequest?->receiverCity;

        $totalAmount = $this->invoice->amount ?? 0;
        $commission = $this->invoice->commission_value ?? 0;
        $totalAfterCommission = $this->getAmountAfterCommission();

        return [
            'id' => $this->id,
            'status' => ShipmentStatus::getLabel($this->shipment_status->value),
            'paymentStatus' => InvoiceStatus::getLabel($this->payment_status),
            'createdAt' => optional($this->created_at)->format('Y-m-d H:m:s'),
            'estimatedDelivery' => optional($this->delivered_at)->format('Y-m-d H:m:s'),
            'instantDelivery' => (bool)($shipmentRequest?->is_express),
            'shipmentType' => ShippingType::getLabel($shipmentRequest?->shipping_type),
            'fromCity' => CityResource::make($fromCity),
            'toCity' => CityResource::make($toCity),
            'totalAmount' => (float)$totalAmount,
            'commission' => (float)$commission,
            'totalAfterCommission' => round($totalAfterCommission, 2),
            'weight' => (float)$this->total_weight ?? 0,
            'volume' => (float)$this->total_volume ?? 0,
        ];
    }
    protected function getAmountAfterCommission(): float
    {
        if ($this->invoice->commission_type === 'percentage') {
            return $this->invoice->amount - ($this->invoice->amount * $this->invoice->commission_value / 100);
        }
        return (float) ($this->invoice->amount - $this->invoice->commission_value);
    }


}
