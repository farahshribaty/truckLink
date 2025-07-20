<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting;
use App\Enums\SettingKey;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            SettingKey::PERCENTAGE->value => '10',
            SettingKey::COMPANY_POLICY->value => 'COMPANY POLICY',
            SettingKey::ABOUT_US->value => 'About Us',
            SettingKey::CONTACT_EMAIL->value => 'info@company.com',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate([
                'key' => $key,
            ], [
                'value' => $value,
            ]);
        }
    }
} 