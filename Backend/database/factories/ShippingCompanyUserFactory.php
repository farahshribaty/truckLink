<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShippingCompanyUser>
 */
class ShippingCompanyUserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => '+963' . $this->faker->numerify('9########'),
            'user_name' => $this->faker->unique()->userName(),
            'password' => bcrypt('password'), 
            'account_status' => $this->faker->numberBetween(0, 1),
            'is_company' => true,
            'manager_id' => null,
            'remember_token' => Str::random(10),
        ];
    }
}
