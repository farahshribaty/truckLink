<?php

namespace Database\Factories;

use App\Models\ShipmentRequestItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ShipmentRequestItem>
 */
class ShipmentRequestItemFactory extends Factory
{
    protected $model = ShipmentRequestItem::class;

    public function definition(): array
    {
        return [
            'shipment_request_id' => null,
            'transferred_materials_id' => \App\Models\TransferredMaterial::inRandomOrder()->value('id'),
            'product_name' => $this->faker->word,
            'product_image' => $this->faker->imageUrl(200, 200, 'product'),
            'description' => $this->faker->sentence,
            'is_fragile' => $this->faker->boolean,
            'weight' => $this->faker->randomFloat(2, 1, 100),
            'volume' => $this->faker->randomFloat(2, 0.1, 10),
        ];
    }
}
