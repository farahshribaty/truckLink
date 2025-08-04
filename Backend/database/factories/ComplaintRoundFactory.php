<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ComplaintRound>
 */
class ComplaintRoundFactory extends Factory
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
            'round_number' => 1,
            'start_date' => now()->subDays(rand(0, 3)),
            'end_date' => null,
        ];
    }
}
