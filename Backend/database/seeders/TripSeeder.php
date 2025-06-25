<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\ShippingCompany;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\App;
use App\Helpers\TripSeederHelper;
use App\Models\Branch;

class TripSeeder extends Seeder
{
    public function run(): void
    {
        \App\Models\Trip::factory()->count(10)->create();

        $company = ShippingCompany::first();
        $factory = Factory::first();  
        $checkpoints = Branch::where('shipping_company_id', $company->id)
        ->where('is_main',true)
        ->pluck('city_id')
        ->toArray();

        for ($i = 0; $i < 3; $i++) {
            TripSeederHelper::createValidPartialTripWithShipments($checkpoints, $company, $factory);
        }

        $startCity = $checkpoints[0];
        $endCity = $checkpoints[1];
        for ($i = 0; $i < 3; $i++) {
            TripSeederHelper::createValidFullTripWithShipments($endCity, $company, $factory);
        }
    }
}
