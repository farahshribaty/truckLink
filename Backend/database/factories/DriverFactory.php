<?php

namespace Database\Factories;

use App\Models\Driver;
use App\Models\ShippingCompany;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Driver>
 */
class DriverFactory extends Factory
{
    protected $model = Driver::class;

    public function definition(): array
    {
        return [
            'shipping_company_id' => \App\Models\ShippingCompany::inRandomOrder()->value('id'),
            'first_name' => $this->faker->firstName,
            'last_name' => $this->faker->lastName,
            'phone' => '+963' . $this->faker->numerify('9########'),
            'age' => $this->faker->numberBetween(20, 60),
            'national_id' => $this->faker->unique()->numerify('############'),
            'account_status' => $this->faker->randomElement([0, 1]),
            'is_available' => $this->faker->boolean(80), // 80% متاح
        ];
    }
}
