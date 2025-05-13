<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShippingCompany>
 */
class ShippingCompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipping_company_user_id' => \App\Models\ShippingCompanyUser::factory(),
            'company_name' => $this->faker->unique()->company(),
            'company_image' => $this->faker->imageUrl(640, 480, 'business', true, 'Company'),
            'cover_image' => $this->faker->imageUrl(640, 480, 'cover', true, 'Company'),
            'company_email' => $this->faker->unique()->safeEmail(),
            'description' => $this->faker->optional()->text(150),
            'start_day' => $this->faker->numberBetween(1, 7), 
            'end_day' => $this->faker->numberBetween(1, 7),
            'start_hour' => $this->faker->time('H:i'),
            'end_hour' => $this->faker->time('H:i'),
            'shipping_type' => $this->faker->numberBetween(0, 2), // Example: 0 = partial, 1 = full, 2 = both
            'shipping_type' => $this->faker->numberBetween(0, 2),
            'is_available' => $this->faker->boolean(80), // 80% chance true
            'founding_date' => $this->faker->optional()->date('Y-m-d'),
        ];
    }
}
