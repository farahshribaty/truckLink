<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Factory>
 */
class FactoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => \App\Models\FactoryUser::factory(),
            'factory_name' => $this->faker->unique()->company(),
            'registration_date' => $this->faker->dateTimeThisDecade(),
            'active_status' => $this->faker->boolean(70), // 70% فعال
        ];
    }
}
