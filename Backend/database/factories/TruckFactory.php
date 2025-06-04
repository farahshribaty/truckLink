<?php

namespace Database\Factories;

use App\Models\ShippingCompany;
use App\Models\Truck;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Truck>
 */
class TruckFactory extends Factory
{
    protected $model = Truck::class;

    public function definition(): array
    {
        return [
            'shipping_company_id' => \App\Models\ShippingCompany::inRandomOrder()->value('id'),
            'plate_number' => $this->faker->unique()->bothify('TRK-####'),
            'capacity' => $this->faker->numberBetween(5, 20),
            'truck_type' => $this->faker->randomElement([1, 2, 3, 4, 5]),
            'status' => $this->faker->randomElement([0 ,1, 2]),
        ];
    }
}
