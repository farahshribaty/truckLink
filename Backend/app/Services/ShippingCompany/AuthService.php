<?php

namespace App\Services\ShippingCompany;

use App\Models\ShippingCompany;
use App\Models\ShippingCompanyMaterial;
use Illuminate\Support\Str;
use App\Models\ShippingCompanyUser;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Exceptions\AuthenticationException;

class AuthService{

    public function register(array $userData ,array $companyData , array $companyMaterial)
    {
        $user = ShippingCompanyUser::create($userData);

        if (isset($companyData['company_image'])) {
            $companyData['company_image'] = $companyData['company_image']->store('company_images', 'public');
        }
    
        $companyData['shipping_company_user_id'] = $user->id;
    
        $company = ShippingCompany::create($companyData);
        $company->materials()->sync($companyMaterial);
        $accessToken = $user->createToken('accessToken')->accessToken;

        return [$user , $accessToken];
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

    public function makeVerifyRequest($user){
        $user->is_active = true;
        //still need to make the reqeusts table for the shipping company 
        //and after that create the request
    }

    public function forgetPassword(array $data): void
    {
        $status = Password::broker('shipping_company_users')->sendResetLink(
            ['email' => $data['email']]
        );

        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [trans($status)],
            ]);
        }
    }

    public function resetPassword(array $data): void
    {
        $status = Password::broker('shipping_company_users')->reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'token' => $data['token'],
            ],    
            function (ShippingCompanyUser $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password)
                ])->setRememberToken(Str::random(60));

                $user->save();
                event(new PasswordReset($user));
            }
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }
    }
}