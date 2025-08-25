<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CitySeeder::class,
            SuperAdminSeeder::class,
            TransferredMaterialsSeeder::class,
            // ShippingCompanySeeder::class,
            // BranchSeeder::class,
            // FactorySeeder::class,
            // ShipmentRequestSeeder::class,
            // ShipmentSeeder::class,
            // InvoiceSeeder::class,
            // DriverSeeder::class,
            // TruckSeeder::class,
            // TripSeeder::class,
            SettingsSeeder::class,
            ComplaintTypeSeeder::class,
        ]);
    }
}
