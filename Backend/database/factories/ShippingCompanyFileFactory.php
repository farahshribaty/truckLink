<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShippingCompanyFile>
 */
class ShippingCompanyFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_company_id' => \App\Models\ShippingCompany::factory(), 
            'file_type' => $this->faker->numberBetween(0, 5), 
            'file_path' => 'uploads/' . $this->faker->uuid . '.png',
            'uploaded_at' => $this->faker->dateTimeThisYear(),
        ];
    }
}
