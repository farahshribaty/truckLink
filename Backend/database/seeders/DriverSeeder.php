<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\ShippingCompany;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DriverSeeder extends Seeder
{
    public function run(): void
    {
        if (ShippingCompany::count() == 0) {
            \App\Models\ShippingCompany::factory(5)->create();
        }

        $companies = ShippingCompany::all();
        
        foreach ($companies as $company) {
            Driver::factory()
                ->count(4)
                ->create([
                    'shipping_company_id' => $company->id,
                ]);
        }
    }
}
