<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Models\FactoryUser;
use App\Models\Factory;
use App\Models\City;
use App\Models\FactoryAddress;
use App\Enums\FileType;
use App\Models\FactoryFile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;

class FactorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create factories with different statuses
        $this->createVerifiedFactory();
        $this->createPendingFactory();
        $this->createBlockedFactory();
        $this->createActiveFactory();
        
        $this->command->info('Factory data seeded successfully.');
    }
    
    /**
     * Create a verified factory.
     */
    private function createVerifiedFactory(): void
    {
        // Check if this factory already exists
        if (FactoryUser::where('email', 'factoryverified@example.com')->exists()) {
            $this->command->info('Verified factory already exists. Skipping creation.');
            return;
        }
        
        // Get a city for the factory address
        $city = City::first();
        
        if (!$city) {
            $this->command->error('No cities found in the database. Please run CitySeeder first.');
            return;
        }
        
        // Create factory user (owner)
        $user = FactoryUser::create([
            'first_name' => 'Factory',
            'last_name' => 'Verified',
            'phone' => '966555111222',
            'user_name' => 'factoryverified',
            'email' => 'factoryverified@example.com',
            'password' => Hash::make('password'),
            'account_status' => AccountStatus::VERIFIED->value,
            'is_admin' => true,
            'is_factory' => true,
        ]);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Verified Manufacturing Ltd',
            'registration_date' => Carbon::now()->subMonths(6),
            'active_status' => true,
        ]);
        
        // Create factory address
        FactoryAddress::create([
            'factory_id' => $factory->id,
            'city_id' => $city->id,
            'address' => 'Verified Industrial Zone, Building 123, Street 45',
            'latitude' => 24.7136,
            'longitude' => 46.6753,
            'is_main' => true,
        ]);
        
        // Create a sample commercial record file
        $this->createSampleCommercialRecord($user);
        
        // Create employees
        $this->createEmployeesForFactory($factory->id, AccountStatus::VERIFIED->value, 2, 'verified');
        
        $this->command->info('Verified factory created successfully.');
    }
    
    /**
     * Create a pending factory.
     */
    private function createPendingFactory(): void
    {
        // Check if this factory already exists
        if (FactoryUser::where('email', 'factorypending@example.com')->exists()) {
            $this->command->info('Pending factory already exists. Skipping creation.');
            return;
        }
        
        // Get a city for the factory address
        $city = City::first();
        
        if (!$city) {
            $this->command->error('No cities found in the database. Please run CitySeeder first.');
            return;
        }
        
        // Create factory user (owner)
        $user = FactoryUser::create([
            'first_name' => 'Factory',
            'last_name' => 'Pending',
            'phone' => '966555333444',
            'user_name' => 'factorypending',
            'email' => 'factorypending@example.com',
            'password' => Hash::make('password'),
            'account_status' => AccountStatus::PENDING->value,
            'is_admin' => true,
            'is_factory' => true,
        ]);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Pending Manufacturing Ltd',
            'registration_date' => Carbon::now()->subWeeks(2),
            'active_status' => true,
        ]);
        
        // Create factory address
        FactoryAddress::create([
            'factory_id' => $factory->id,
            'city_id' => $city->id,
            'address' => 'Pending Industrial Zone, Building 456, Street 78',
            'latitude' => 24.8136,
            'longitude' => 46.7753,
            'is_main' => true,
        ]);
        
        // Create a sample commercial record file
        $this->createSampleCommercialRecord($user);
        
        // Create employees
        $this->createEmployeesForFactory($factory->id, AccountStatus::PENDING->value, 2, 'pending');
        
        $this->command->info('Pending factory created successfully.');
    }
    
    /**
     * Create a blocked factory.
     */
    private function createBlockedFactory(): void
    {
        // Check if this factory already exists
        if (FactoryUser::where('email', 'factoryblocked@example.com')->exists()) {
            $this->command->info('Blocked factory already exists. Skipping creation.');
            return;
        }
        
        // Get a city for the factory address
        $city = City::first();
        
        if (!$city) {
            $this->command->error('No cities found in the database. Please run CitySeeder first.');
            return;
        }
        
        // Create factory user (owner)
        $user = FactoryUser::create([
            'first_name' => 'Factory',
            'last_name' => 'Blocked',
            'phone' => '966555555666',
            'user_name' => 'factoryblocked',
            'email' => 'factoryblocked@example.com',
            'password' => Hash::make('password'),
            'account_status' => AccountStatus::BLOCKED->value,
            'block_reason' => 'Violation of platform terms and conditions',
            'is_admin' => true,
            'is_factory' => true,
        ]);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Blocked Manufacturing Ltd',
            'registration_date' => Carbon::now()->subMonths(9),
            'active_status' => false,
        ]);
        
        // Create factory address
        FactoryAddress::create([
            'factory_id' => $factory->id,
            'city_id' => $city->id,
            'address' => 'Blocked Industrial Zone, Building 789, Street 90',
            'latitude' => 24.9136,
            'longitude' => 46.8753,
            'is_main' => true,
        ]);
        
        $this->command->info('Blocked factory created successfully.');
    }
    
    /**
     * Create an active factory.
     */
    private function createActiveFactory(): void
    {
        // Check if this factory already exists
        if (FactoryUser::where('email', 'factoryactive@example.com')->exists()) {
            $this->command->info('Active factory already exists. Skipping creation.');
            return;
        }
        
        // Get a city for the factory address
        $city = City::first();
        
        if (!$city) {
            $this->command->error('No cities found in the database. Please run CitySeeder first.');
            return;
        }
        
        // Create factory user (owner)
        $user = FactoryUser::create([
            'first_name' => 'Factory',
            'last_name' => 'Active',
            'phone' => '966555777888',
            'user_name' => 'factoryactive',
            'email' => 'factoryactive@example.com',
            'password' => Hash::make('password'),
            'account_status' => AccountStatus::ACTIVE->value,
            'is_admin' => true,
            'is_factory' => true,
        ]);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Active Manufacturing Ltd',
            'registration_date' => Carbon::now()->subMonths(3),
            'active_status' => true,
        ]);
        
        // Create factory address
        FactoryAddress::create([
            'factory_id' => $factory->id,
            'city_id' => $city->id,
            'address' => 'Active Industrial Zone, Building 321, Street 54',
            'latitude' => 24.6136,
            'longitude' => 46.5753,
            'is_main' => true,
        ]);
        
        // Create a sample commercial record file
        $this->createSampleCommercialRecord($user);
        
        // Create employees
        $this->createEmployeesForFactory($factory->id, AccountStatus::ACTIVE->value, 2, 'active');
        
        $this->command->info('Active factory created successfully.');
    }
    
    /**
     * Create a sample commercial record file for a factory user.
     *
     * @param FactoryUser $user
     */
    private function createSampleCommercialRecord(FactoryUser $user): void
    {
        // Create a sample PDF file
        $samplePdfPath = storage_path('app/temp');
        if (!File::exists($samplePdfPath)) {
            File::makeDirectory($samplePdfPath, 0755, true);
        }
        
        $filePath = $samplePdfPath . '/sample_commercial_record.pdf';
        
        // Create a simple PDF content if it doesn't exist
        if (!File::exists($filePath)) {
            $pdfContent = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/MediaBox[0 0 612 792]/Resources<<>>/Contents 4 0 R/Parent 2 0 R>>endobj 4 0 obj<</Length 51>>stream\nBT /F1 12 Tf 100 700 Td (Commercial Record) Tj ET\nendstream\nendobj\ntrailer<</Size 5/Root 1 0 R>>\n%%EOF";
            File::put($filePath, $pdfContent);
        }
        
        // Create an uploaded file from the sample
        $file = new UploadedFile(
            $filePath,
            'commercial_record.pdf',
            'application/pdf',
            null,
            true
        );
        
        // Store the file using the FactoryFile model
        FactoryFile::storeFile($user->id, FileType::Commercial_Register->value, $file);
    }
    
    /**
     * Create employees for a factory.
     *
     * @param int $factoryId
     * @param int $status
     * @param int $count
     * @param string $prefix
     */
    private function createEmployeesForFactory(int $factoryId, int $status, int $count, string $prefix): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $userName = 'employee' . $prefix . $i;
            $email = 'employee' . $prefix . $i . '@example.com';
            
            // Check if user with this email or username already exists
            if (FactoryUser::where('email', $email)->orWhere('user_name', $userName)->exists()) {
                continue;
            }
            
            FactoryUser::create([
                'first_name' => 'Employee',
                'last_name' => ucfirst($prefix) . ' ' . $i,
                'phone' => '9665551' . rand(1000, 9999),
                'user_name' => $userName,
                'email' => $email,
                'password' => Hash::make('password'),
                'account_status' => $status,
                'is_admin' => false,
                'is_factory' => true,
                'factory_id' => $factoryId,
            ]);
        }
    }
}