<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\ShippingCompany;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use App\Helpers\TripSeederHelper; 

class TripSeeder extends Seeder
{
    public function run(): void
    {
        \App\Models\Trip::factory()->count(10)->create();

        $company = ShippingCompany::first();
        $factory = Factory::first();  
        $checkpoints = [5, 7, 10, 13];

        TripSeederHelper::createValidPartialTripWithShipments($checkpoints, $company, $factory);
        TripSeederHelper::createValidFullTripWithShipments(5 , 7, $company, $factory);

    }
}
