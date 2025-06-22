<?php

namespace Database\Factories;

use App\Models\Trip;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Trip>
 */
class TripFactory extends Factory
{
    protected $model = Trip::class;

    public function definition()
    {
        return [
            'truck_id' => \App\Models\Truck::factory(),
            'driver_id' => \App\Models\Driver::factory(),
            'shipping_company_id' => \App\Models\ShippingCompany::factory(),
            'start_city_id' => $this->faker->randomElement([1,6]),
            'end_city_id' => $this->faker->randomElement([7,14]),
            'start_time' => now(),
            'end_time' => now()->addHours(rand(2, 12)),
            'type' => $this->faker->randomElement([0,1]),
            'status' => $this->faker->randomElement([0,1,2]),
            'total_distance' => $this->faker->randomFloat(2, 100, 1000),
            'estimated_time' => $this->faker->numberBetween(10, 120),
        ];
    }
}
