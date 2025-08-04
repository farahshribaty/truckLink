<?php

namespace Database\Factories;

use App\Enums\ComplaintStatus;
use App\Models\ComplaintType;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Complaint>
 */
class ComplaintFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Shipment::inRandomOrder()->first()->id ?? 1,
            'type_id' => ComplaintType::inRandomOrder()->first()->id,
            'complainant_id' => 1, // user or factory ID
            'complainant_type' => 'App\Models\Factory',
            'defendant_id' => 2,
            'defendant_type' => 'App\Models\ShippingCompany',
            'description' => $this->faker->paragraph,
            'status' => ComplaintStatus::Pending->value,
            'current_round_number' => 1,
            'current_round_start_date' => now(),
        ];
    }
}
