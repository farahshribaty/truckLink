<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FactoryFile>
 */
class FactoryFileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'factory_user_id' => \App\Models\FactoryUser::factory(),
            // 'file_type' => $this->faker->numberBetween(0, 5), 
            'file_type' => $this->faker->randomElement(['PDF', 'DOCX', 'LICENSE', 'CERT']),
            'file_path' => 'uploads/factory/' . $this->faker->uuid . '.pdf',
            'uploaded_at' => $this->faker->dateTimeThisYear(),
        ];
    }
}
