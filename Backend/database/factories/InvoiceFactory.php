<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Shipment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'shipment_id'      => \App\Models\Shipment::inRandomOrder()->value('id'),
            'factory_id'       => \App\Models\Factory::inRandomOrder()->value('id'),
            'amount'           => $this->faker->randomFloat(2, 100, 10000),
            'commission_type'  => $this->faker->randomElement(['percentage', 'fixed']),
            'commission_value' => $this->faker->randomFloat(2, 5, 25),
            'status'           => $this->faker->numberBetween(0,1),
        ];
    }
}
