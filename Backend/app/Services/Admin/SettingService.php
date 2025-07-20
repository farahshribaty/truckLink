<?php

namespace App\Services\Admin;

use App\Models\Setting;
use App\Enums\SettingKey;

class SettingService
{
    public function getAll()
    {
        return Setting::all(['key', 'value']);
    }

    public function getByKey(string $key)
    {
        return Setting::where('key', $key)->first();
    }

    public function update(string $key, $value)
    {
        $setting = Setting::where('key', $key)->first();
        if (!$setting) {
            return null;
        }
        $setting->value = $value;
        $setting->save();
        return $setting;
    }
} 