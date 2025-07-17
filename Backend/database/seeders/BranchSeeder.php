<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\City;
use App\Models\ShippingCompany;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cities = City::all(); 

        ShippingCompany::all()->each(function ($company) use ($cities) {
            foreach ($cities as $city) {
                Branch::factory()->create([
                    'shipping_company_id' => $company->id,
                    'city_id' => $city->id,
                    'is_main' => true,
                ]);

                Branch::factory()->create([
                    'shipping_company_id' => $company->id,
                    'city_id' => $city->id,
                    'is_main' => false,
                ]);
            }
        });
    }
}
