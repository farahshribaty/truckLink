<?php

namespace Database\Seeders;

use Database\Factories\ShipmentFactory;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    public function run(): void
    {
        $factory = new ShipmentFactory();

        for ($i = 0; $i < 10; $i++) {
            $factory->create();
        }
    }
}
