<?php

namespace App\Services\ShippingCompany;

use App\Models\ShippingCompany;
use App\Models\ShippingCompanyFile;
use App\Models\ShippingCompanyUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Exceptions\AuthenticationException;

class AuthService{

    public function register(array $userData ,array $companyData): ShippingCompanyUser
    {
        $user = ShippingCompanyUser::create($userData);

        if (isset($companyData['company_image'])) {
            $companyData['company_image'] = $companyData['company_image']->store('company_images', 'public');
        }
    
        $companyData['shipping_company_user_id'] = $user->id;
    
        $company = ShippingCompany::create($companyData);
        return $user;
    }

    public function login(array $credentials)
    {
        $user = ShippingCompanyUser::where('user_name', $credentials['user_name'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException(__('messages.invalid_credentials'));
        }
        $accessToken = $user->createToken('accessToken')->accessToken;
        return $accessToken;
    }
}