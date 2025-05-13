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
        $cities = City::pluck('id')->toArray();

        ShippingCompany::all()->each(function ($company) use ($cities) {
            $cityOne = fake()->randomElement($cities);
            $cityTwo = fake()->randomElement($cities);

            $isFirstMain = fake()->boolean();

            Branch::factory()->create([
                'shipping_company_id' => $company->id,
                'city_id' => $cityOne,
                'is_main' => $isFirstMain,
            ]);

            Branch::factory()->create([
                'shipping_company_id' => $company->id,
                'city_id' => $cityTwo,
                'is_main' => !$isFirstMain || $cityOne === $cityTwo ? false : fake()->boolean(50),
            ]);
        });
    }
}
