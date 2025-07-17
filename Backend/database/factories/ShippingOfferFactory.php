<?php

namespace Database\Factories;

use App\Enums\ShippingType;
use App\Models\ShipmentRequest;
use App\Models\ShippingOffer;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShippingOfferFactory extends Factory
{
    protected $model = ShippingOffer::class;

    public function definition(): array
    {
        $shippingCompany = \App\Models\ShippingCompany::inRandomOrder()->with('branches')->first();

        $branchIds = $shippingCompany?->branches->pluck('id')->toArray() ?? [];
        
        $shipmentRequest = $overrides['shipment_request'] ?? ShipmentRequest::inRandomOrder()->first();
        $isPartial = $shipmentRequest?->shipping_type === ShippingType::PARTIAL->value;
        if ($isPartial) {
            logger("✅ Partial offer - will have valid_until");
        } else {
            logger("❌ Not partial - valid_until will be null");
        }
        $toCityId = $shipmentRequest?->receiver_city_id;
        $cityBranches = $shippingCompany?->branches
        ->where('city_id', $toCityId)
        ->pluck('id')
        ->toArray() ?? [];

        return [
            'shipment_request_id' => $shipmentRequest?->id,
            'shipping_company_id' => $shippingCompany?->id,
            'estimated_cost' => $this->faker->randomFloat(2, 50, 1000),
            'estimated_time' => $this->faker->numberBetween(1, 7) . ' days',
            'status' => $this->faker->numberBetween(0,2),
            'valid_until' => $isPartial ? now()->addDays(rand(1, 5)) : null,
            'notes' => $this->faker->optional()->sentence,
            'receiver_branch_ids' => count($cityBranches) > 0
            ? $this->faker->randomElements($cityBranches, rand(1, min(3, count($cityBranches))))
            : [],
            'delivery_branch_id' => count($branchIds) > 0 
                ? $this->faker->randomElement($branchIds) 
                : null,
        ];
    }
}
