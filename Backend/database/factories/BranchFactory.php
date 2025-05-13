<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Branch>
 */
class BranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_company_id' => \App\Models\ShippingCompany::inRandomOrder()->first()->id,
            'city_id' => \App\Models\City::inRandomOrder()->first()->id,
            'location' => $this->faker->address(),
            'lat' => $this->faker->latitude(33.0, 37.5),
            'long' => $this->faker->longitude(35.5, 42.0),
            'phone' => '+963' . $this->faker->numerify('9########'),
            'is_main' => false, 
        ];
    }
}
