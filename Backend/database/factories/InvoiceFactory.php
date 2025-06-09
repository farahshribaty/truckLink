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
        $commission_type = $this->faker->randomElement(['percentage' , 'fixed']);
        $commission_value = $commission_type === 'percentage' 
        ? $this->faker->randomElement([5,10,15,20,25]) : $this->faker->randomFloat(2, 5, 25);
        
        return [
            'shipment_id'      => \App\Models\Shipment::inRandomOrder()->value('id'),
            'factory_id'       => \App\Models\Factory::inRandomOrder()->value('id'),
            'amount'           => $this->faker->randomFloat(2, 100, 10000),
            'commission_type'  => $commission_type,
            'commission_value' => $commission_value,
            'commission_status'=> $this->faker->numberBetween(0,1),
            'status'           => $this->faker->numberBetween(0,1),
        ];
    }
}
