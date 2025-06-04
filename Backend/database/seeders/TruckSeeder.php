<?php

namespace Database\Seeders;

use App\Models\ShippingCompany;
use App\Models\Truck;
use Illuminate\Database\Seeder;

class TruckSeeder extends Seeder
{
    public function run(): void
    {
        if (ShippingCompany::count() == 0) {
            \App\Models\ShippingCompany::factory(5)->create();
        }

        $companies = ShippingCompany::all();
        
        foreach ($companies as $company) {
            Truck::factory()->count(4)->create([
                    'shipping_company_id' => $company->id,
                ]);
        }
    }
}
