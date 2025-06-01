<?php

namespace Database\Seeders;

use App\Models\FactoryUser;
use App\Models\ShippingCompanyUser;
use Illuminate\Database\Seeder;

class AccountsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        ShippingCompanyUser::factory()->create([
            'user_name' => 'company',
            'email' => 'shipping@example.com',
            'password' => bcrypt('password'),
            'account_status' => 2,
        ]);

    }
}
