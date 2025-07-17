<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\RequestStatus;
use App\Models\FactoryUser;
use App\Models\Factory;
use App\Models\City;
use App\Models\FactoryAddress;
use App\Enums\FileType;
use App\Models\FactoryFile;
use App\Models\VerificationRequest;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Carbon\Carbon;
use Illuminate\Support\Arr;

class FactorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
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
        $imageFiles = [
            'fac1.jpg',
            'fac2.jpeg',
            'fac3.jpeg',
            'fac4.jpeg',
        ];
        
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
        $factoryImage = 'factory_images/' . Arr::random($imageFiles);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Verified Manufacturing Ltd',
            'factory_image' => $factoryImage,
            'registration_date' => Carbon::now()->subMonths(6),
            'active_status' => true,
        ]);
        
        // Create factory address
        for ($j = 0; $j < 20; $j++){
            FactoryAddress::create([
            'factory_id' => $factory->id,
            'city_id' =>  \App\Models\City::inRandomOrder()->value('id'),
            'address' => 'Verified Industrial Zone, Building 123, Street 45',
            'latitude' => 24.7136,
            'longitude' => 46.6753,
            'is_main' => true,
        ]);
        }
        
        // Create a sample commercial record image
        $this->createSampleCommercialRecordImage($user);
        
        // Create verification request with Accepted status
        $this->createVerificationRequest($factory->id, RequestStatus::Accepted->value, false, Carbon::now()->subMonths(5));
        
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
        $imageFiles = [
            'fac1.jpg',
            'fac2.jpeg',
            'fac3.jpeg',
            'fac4.jpeg',
        ];
        $factoryImage = 'factory_images/' . Arr::random($imageFiles);

        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Pending Manufacturing Ltd',
            'factory_image' => $factoryImage,
            'registration_date' => Carbon::now()->subWeeks(2),
            'active_status' => true,
        ]);
        
        // Create factory address
        for ($j = 0; $j < 5; $j++){
            FactoryAddress::create([
                'factory_id' => $factory->id,
                'city_id' =>  \App\Models\City::inRandomOrder()->value('id'),
                'address' => 'Pending Industrial Zone, Building 456, Street 78',
                'latitude' => 24.8136,
                'longitude' => 46.7753,
                'is_main' => true,
            ]);
        }
        // Create a sample commercial record image
        $this->createSampleCommercialRecordImage($user);
        
        // Create verification request with Pending status
        $this->createVerificationRequest($factory->id, RequestStatus::Pending->value, false, Carbon::now()->subWeeks(1));
        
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

        $imageFiles = [
            'fac1.jpg',
            'fac2.jpeg',
            'fac3.jpeg',
            'fac4.jpeg',
        ];
        $factoryImage = 'factory_images/' . Arr::random($imageFiles);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Blocked Manufacturing Ltd',
            'factory_image' => $factoryImage,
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
        
        // Create a sample commercial record image
        $this->createSampleCommercialRecordImage($user);
        
        // Create verification request with Rejected status
        $this->createVerificationRequest($factory->id, RequestStatus::Rejected->value, false, Carbon::now()->subMonths(8), 
            Carbon::now()->subMonths(7), 'Violation of platform terms and conditions');
        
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

        $imageFiles = [
            'fac1.jpg',
            'fac2.jpeg',
            'fac3.jpeg',
            'fac4.jpeg',
        ];
        $factoryImage = 'factory_images/' . Arr::random($imageFiles);
        
        // Create the factory
        $factory = Factory::create([
            'user_id' => $user->id,
            'factory_name' => 'Active Manufacturing Ltd',
            'factory_image' => $factoryImage,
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
        
        // Create a sample commercial record image
        $this->createSampleCommercialRecordImage($user);
        
        // Create verification request with Pending status (appropriate for an ACTIVE user)
        $this->createVerificationRequest($factory->id, RequestStatus::Pending->value, false, Carbon::now()->subMonths(1));
        
        // Create employees
        $this->createEmployeesForFactory($factory->id, AccountStatus::ACTIVE->value, 2, 'active');
        
        $this->command->info('Active factory created successfully.');
    }
    
    /**
     * Create a sample commercial record image for a factory user.
     *
     * @param FactoryUser $user
     */
    private function createSampleCommercialRecordImage(FactoryUser $user): void
    {
        // Create a sample JPEG image
        $sampleImagePath = storage_path('app/temp');
        if (!File::exists($sampleImagePath)) {
            File::makeDirectory($sampleImagePath, 0755, true);
        }
        
        $filePath = $sampleImagePath . '/sample_commercial_record.jpg';
        
        // Create a simple JPEG image if it doesn't exist
        if (!File::exists($filePath)) {
            // Create a very simple image
            $image = imagecreate(600, 400);
            $backgroundColor = imagecolorallocate($image, 255, 255, 255);
            $textColor = imagecolorallocate($image, 0, 0, 0);
            imagestring($image, 5, 150, 150, 'Commercial Record', $textColor);
            imagestring($image, 3, 150, 180, 'Factory ID: ' . $user->id, $textColor);
            imagestring($image, 3, 150, 200, 'Date: ' . date('Y-m-d'), $textColor);
            
            // Save the image
            imagejpeg($image, $filePath, 90);
            imagedestroy($image);
        }
        
        // Create an uploaded file from the sample
        $file = new UploadedFile(
            $filePath,
            'commercial_record.jpg',
            'image/jpeg',
            null,
            true
        );
        
        // Store the file using the FactoryFile model
        FactoryFile::storeFile($user->id, FileType::Commercial_Register->value, $file);
    }
    
    /**
     * Create a verification request for a factory.
     *
     * @param int $factoryId
     * @param int $status RequestStatus enum value
     * @param bool $isUpdate
     * @param Carbon|null $submittedAt
     * @param Carbon|null $processedAt
     * @param string|null $adminNotes
     * @return VerificationRequest
     */
    private function createVerificationRequest(
        int $factoryId, 
        int $status, 
        bool $isUpdate = false,
        ?Carbon $submittedAt = null,
        ?Carbon $processedAt = null,
        ?string $adminNotes = null
    ): VerificationRequest {
        $verificationRequest = new VerificationRequest();
        $verificationRequest->factory_id = $factoryId;
        $verificationRequest->status = $status;
        $verificationRequest->is_update = $isUpdate;
        $verificationRequest->submitted_at = $submittedAt ?? now();
        
        // Only set processed_at for Accepted or Rejected status
        if (in_array($status, [RequestStatus::Accepted->value, RequestStatus::Rejected->value])) {
            $verificationRequest->processed_at = $processedAt ?? now();
            $verificationRequest->admin_notes = $adminNotes;
        }
        
        $verificationRequest->save();
        return $verificationRequest;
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