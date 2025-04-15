<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\City;
use Illuminate\Support\Facades\DB;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('cities')->truncate();
        // Re-enable foreign key checks after truncate
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        $cities = [
            [
                'name_ar' => 'دمشق',
                'name_en' => 'Damascus'
            ],
            [
                'name_ar' => 'ريف دمشق',
                'name_en' => 'Rural Damascus'
            ],
            [
                'name_ar' => 'حلب',
                'name_en' => 'Aleppo'
            ],
            [
                'name_ar' => 'حماة',
                'name_en' => 'Hama'
            ],
            [
                'name_ar' => 'حمص',
                'name_en' => 'Homs'
            ],
            [
                'name_ar' => 'اللاذقية',
                'name_en' => 'Latakia'
            ],
            [
                'name_ar' => 'طرطوس',
                'name_en' => 'Tartus'
            ],
            [
                'name_ar' => 'درعا',
                'name_en' => 'Daraa'
            ],
            [
                'name_ar' => 'القنيطرة',
                'name_en' => 'Quneitra'
            ],
            [
                'name_ar' => 'السويداء',
                'name_en' => 'As-Suwayda'
            ],
            [
                'name_ar' => 'الحسكة',
                'name_en' => 'Al-Hasakah'
            ],
            [
                'name_ar' => 'الرقة',
                'name_en' => 'Raqqa'
            ],
            [
                'name_ar' => 'دير الزور',
                'name_en' => 'Deir ez-Zor'
            ],
            [
                'name_ar' => 'إدلب',
                'name_en' => 'Idlib'
            ],
        ];

        // Insert cities into the database
        foreach ($cities as $city) {
            City::create($city);
        }
    }
}