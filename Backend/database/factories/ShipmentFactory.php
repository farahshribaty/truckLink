<?php

namespace Database\Factories;

use App\Models\Shipment;
use App\Models\ShipmentRequest;
use App\Models\ShippingCompany;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Shipment>
 */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        return [
            'shipment_request_id' => ShipmentRequest::inRandomOrder()->value('id'),
            'shipping_company_id' => ShippingCompany::inRandomOrder()->value('id'),
            'tracking_code' => strtoupper($this->faker->bothify('TRK###??')),
            'total_weight' => $this->faker->randomFloat(2, 5, 100), // in KG
            'total_volume' => $this->faker->randomFloat(2, 0.5, 5), // in m³
            'payment_status' => $this->faker->boolean(),
            'shipment_status' => $this->faker->numberBetween(0, 2),
            'delivered_at' => $this->faker->optional(0.2)->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
