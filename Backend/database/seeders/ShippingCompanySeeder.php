<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Branch;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Database\Seeder;
use App\Models\ShippingCompany;
use App\Models\ShippingCompanyFile;
use App\Models\ShippingCompanyUser;
use App\Models\TransferredMaterial;

class ShippingCompanySeeder extends Seeder
{
    public function run(): void
    {
        $imageFiles = [
            'imagesn.png',
            'imagesm.png',
            'images.png',
            'images.jpeg',
        ];

        $materialIds = TransferredMaterial::pluck('id')->toArray();
        $cityIds = City::pluck('id')->toArray();

        for ($i = 1; $i <= 5; $i++) {

            $user = ShippingCompanyUser::create([
                'first_name' => 'Company',
                'last_name' => $i,
                'email' => "company{$i}@example.com",
                'phone' => '+9639' . rand(100000000, 999999999),
                'user_name' => "company{$i}",
                'password' => bcrypt('password'),
                'account_status' => 1,
                'is_company' => true,
                'remember_token' => Str::random(10),
            ]);

            $companyImage = 'company_images/' . Arr::random($imageFiles);
            $coverImage = 'company_images/' . Arr::random($imageFiles);

            $company = ShippingCompany::create([
                'shipping_company_user_id' => $user->id,
                'company_name' => "Shipping Co {$i}",
                'company_email' => "company{$i}@example.com",
                'company_image' => $companyImage,
                'cover_image' => $coverImage,
                'description' => "This is a test shipping company #{$i}",
                'founding_date' => now()->subYears(rand(1, 10))->format('Y-m-d'),
                'start_day' => rand(1, 7),
                'end_day' => rand(1, 7),
                'start_hour' => '08:00',
                'end_hour' => '17:00',
                'shipping_type' => rand(0, 2),
                'is_available' => true,
            ]);

            for ($j = 1; $j <= 5; $j++) {
                Branch::factory()->create([
                    'shipping_company_id' => $company->id,
                    'city_id' => Arr::random($cityIds),
                    'is_main' => true
                ]);
            }

            $company->materials()->sync(
                collect($materialIds)->random(rand(1, min(3, count($materialIds))))
            );

            ShippingCompanyFile::factory(rand(1, 3))->create([
                'shipping_company_id' => $company->id,
            ]);
        }
    }
}