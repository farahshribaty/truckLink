<?php

namespace Database\Seeders;

use App\Models\Factory;
use App\Models\FactoryFile;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FactorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Factory::factory()
            ->count(5)
            ->hasFiles(2) 
            ->create();
    }
}
