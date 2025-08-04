<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ComplaintMessage>
 */
class ComplaintMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'complaint_id' => \App\Models\Complaint::inRandomOrder()->first()->id,
            'round_id' => \App\Models\ComplaintRound::inRandomOrder()->first()->id,
            'sender_id' => 1,
            'sender_type' => 'App\Models\Factory',
            'message' => $this->faker->sentence,
            'image' => null,
            'is_complainant' => true,
        ];
    }
}
