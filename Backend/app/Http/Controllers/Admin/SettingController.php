<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Enums\SettingKey;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Helpers\ResponseHelper;
use App\Services\Admin\SettingService;

class SettingController extends Controller
{
    public function __construct(private SettingService $settingService) {}

    public function index()
    {
        $settings = $this->settingService->getAll();
        return ResponseHelper::success(__('messages.settings_fetched'), $settings);
    }

    public function show($key)
    {
        $setting = $this->settingService->getByKey($key);
        if (!$setting) {
            return ResponseHelper::error(__('messages.settings_not_found'));
        }
        return ResponseHelper::success(__('messages.settings_fetched'), $setting);
    }

    public function update(Request $request, $key)
    {
        $request->validate([
            'value' => $this->getValidationRule($key),
        ]);

        $setting = $this->settingService->update($key, $request->value);
        if (!$setting) {
            return ResponseHelper::error(__('settings.not_found'));
        }
        return ResponseHelper::success(__('settings.updated'), $setting);
    }

    private function getValidationRule($key)
    {
        return match ($key) {
            SettingKey::PERCENTAGE->value => ['nullable', 'numeric', 'min:0', 'max:100'],
            SettingKey::COMPANY_POLICY->value, SettingKey::ABOUT_US->value => ['nullable', 'string', 'max:10000'],
            SettingKey::CONTACT_EMAIL->value => ['nullable', 'email', 'max:255'],
            default => ['nullable', 'string', 'max:10000'],
        };
    }
} 