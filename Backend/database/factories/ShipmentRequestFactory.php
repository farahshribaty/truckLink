<?php

namespace Database\Factories;

use App\Models\ShipmentRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentRequest>
 */
class ShipmentRequestFactory extends Factory
{
    protected $model = ShipmentRequest::class;

    public function definition(): array
    {
        return [
            'factory_id' => \App\Models\Factory::inRandomOrder()->value('id'),
            'shipping_company_id' => $this->faker->boolean(40) 
                ? \App\Models\ShippingCompany::inRandomOrder()->value('id') 
                : null,
            'factory_address_id' => \App\Models\FactoryAddress::inRandomOrder()->value('id'),
            // 'customs_document_id' => \App\Models\FactoryFile::inRandomOrder()->value('id'),
            'shipping_type' => $this->faker->numberBetween(0,1),
            'is_express' => $this->faker->boolean,
            'receiver_name' => $this->faker->name,
            'receiver_phone' => $this->faker->phoneNumber,
            'receiver_national_id' => $this->faker->numerify('##############'),
            'receiver_city_id' => \App\Models\Branch::inRandomOrder()->value('city_id'),
            'receiver_latitude' => $this->faker->latitude,
            'receiver_longitude' => $this->faker->longitude,
            'receiver_address' => $this->faker->address,
            'status' => $this->faker->numberBetween(0,2),
        ];
    }
}
