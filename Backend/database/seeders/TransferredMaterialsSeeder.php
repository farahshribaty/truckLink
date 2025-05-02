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
            ['name' => 'Electronics'],
            ['name' => 'Food Products'],
            ['name' => 'Furniture'],
            ['name' => 'Clothing'],
            ['name' => 'Cosmetics'],
            ['name' => 'Medical Supplies'],
            ['name' => 'Chemicals'],
            ['name' => 'Auto Parts'],
            ['name' => 'Construction Materials'],
            ['name' => 'Other'],
        ];

        // Insert categories to database
        foreach ($materials as $material) {
            TransferredMaterial::updateOrCreate(
                ['name' => $material['name']],
                $material
            );
        }
    }
}