<?php

namespace Database\Seeders;

use App\Models\TransferredMaterial;
use Illuminate\Database\Seeder;

class TransferredMaterialsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Define common material categories
        $materials = [
            ['name_en' => 'Electronics', 'name_ar' => 'إلكترونيات'],
            ['name_en' => 'Food Products', 'name_ar' => 'منتجات غذائية'],
            ['name_en' => 'Furniture', 'name_ar' => 'أثاث'],
            ['name_en' => 'Clothing', 'name_ar' => 'ملابس'],
            ['name_en' => 'Cosmetics', 'name_ar' => 'مستحضرات تجميل'],
            ['name_en' => 'Medical Supplies', 'name_ar' => 'مستلزمات طبية'],
            ['name_en' => 'Chemicals', 'name_ar' => 'مواد كيميائية'],
            ['name_en' => 'Auto Parts', 'name_ar' => 'قطع غيار سيارات'],
            ['name_en' => 'Construction Materials', 'name_ar' => 'مواد بناء'],
            ['name_en' => 'Other', 'name_ar' => 'أخرى'],
        ];

        // Insert categories to database
        foreach ($materials as $material) {
            TransferredMaterial::updateOrCreate(
                ['name_en' => $material['name_en'], 'name_ar' => $material['name_ar']],
                $material
            );
        }
    }
}