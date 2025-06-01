<?php

namespace Database\Factories;

use App\Models\ShippingOffer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShippingOffer>
 */
class ShippingOfferFactory extends Factory
{
    protected $model = ShippingOffer::class;

    public function definition(): array
    {
        $shippingCompany = \App\Models\ShippingCompany::inRandomOrder()->with('branches')->first();

        $branchIds = $shippingCompany?->branches->pluck('id')->toArray() ?? [];
        
        return [
            'shipment_request_id' => null,
            'shipping_company_id' => $shippingCompany?->id,
            'estimated_cost' => $this->faker->randomFloat(2, 50, 1000),
            'estimated_time' => $this->faker->numberBetween(1, 7) . ' days',
            'notes' => $this->faker->optional()->sentence,
            'status' => $this->faker->numberBetween(0,2),
            'receiver_branch_ids' => $this->faker->randomElements($branchIds, rand(1, min(3, count($branchIds)))),
            'delivery_branch_id' => $this->faker->randomElement($branchIds),
        ];
    }
}
