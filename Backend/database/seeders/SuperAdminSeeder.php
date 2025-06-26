<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if we already have a super admin
        if (User::where('is_super_admin', true)->exists()) {
            $this->command?->info('Super admin already exists. Skipping creation.');
            return;
        }

        // Create a default super admin
        User::create([
            'user_name' => 'Super-Admin',
            'email' => 'admin@trucklink.com',
            'password' => Hash::make('Admin@123'), 
            'phone' => '1234567890',
            'is_super_admin' => true,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->command?->info('Super admin created successfully!');
    }
}