<?php

namespace App\Services\ShippingCompany;

use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Enums\RequestStatus;
use App\Http\Resources\ShippingCompany\UserResource;
use App\Models\deviceToken;
use App\Models\ShippingCompany;
use Illuminate\Support\Str;
use App\Models\ShippingCompanyUser;
use App\Models\User;
use App\Models\VerificationRequest;
use App\Notifications\Auth\VerificationRequested;
use DomainException;
use Exception;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AuthService{

    public function __construct(private FileService $fileService) {
    }

    public function register($request)
    {
        $userData = $request->userData();
        $companyData = $request->companyData();
        $companyMaterial = $request->companyMaterial();

        $user = ShippingCompanyUser::create($userData);
        $user->is_company = true;
        $user->account_status = AccountStatus::PENDING->value;
        $user->save();

        if (isset($companyData['company_image'])) {
            $companyData['company_image'] = $companyData['company_image']->store('company_images', 'public');
        }
        if (isset($companyData['cover_image'])) {
            $companyData['cover_image'] = $companyData['cover_image']->store('company_images', 'public');
        }

        $companyData['shipping_company_user_id'] = $user->id;
        
        $company = ShippingCompany::create($companyData);
        $company->materials()->sync($companyMaterial);
        $accessToken = $user->createToken('shipping')->accessToken;

        return [$user , $accessToken];
    }

    public function login(array $credentials)
    {
        $user = ShippingCompanyUser::where('user_name', $credentials['user_name'])->first();
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new AuthenticationException(__('messages.invalid_credentials'));
        }
        if ($user->account_status === AccountStatus::BLOCKED->value) {
            throw new Exception(__('messages.blocked_account'));
        }

        $tokenResult = $user->createToken('shipping');
        $accessToken = $tokenResult->accessToken;
        $user->load(['shippingCompany','manager.shippingCompany','shippingCompany.verificationRequest','shippingCompany.files' => function($q) {
            $q->orderByDesc('uploaded_at')->limit(2);
        }]);

        return [
            'user'        => UserResource::make($user),
            'accessToken' => $accessToken,
        ];
    }

    public function publicProfile($id)
    {
        $company = ShippingCompany::with('materials','user','branches')->withCount(['shipments as orders_number','offers as offers_number'])->find($id);
        if (!$company) {
            throw new ModelNotFoundException(__('messages.company_not_found'));
        }
        return $company;
    }

    public function updateProfile($request , $user)
    {
        $company = $user->shippingCompany;

        $userData = $request->userData();
        $companyData = $request->companyData();
        $companyMaterial = $request->companyMaterial();
        
        if (!empty($userData['password'])) {
            $userData['password'] = bcrypt($userData['password']);
        } else {
            unset($userData['password']); 
        }

        $user->update($userData);
    
        if (isset($companyData['company_image'])) {
            $companyData['company_image'] = $companyData['company_image']->store('company_images','public');
        }
    
        if (isset($companyData['cover_image'])) {
            $companyData['cover_image'] = $companyData['cover_image']->store('company_images','public');
        }
    
        $company->update($companyData);

        if (!empty($companyMaterial)) {
            $company->materials()->sync($companyMaterial);
        }
        
        $user->load('shippingCompany.materials');
        return $user;
    }

    public function handleVerificationRequest($file1, $file2 , $company, $user)
    {
        DB::beginTransaction();

        try {
            $existingRequest = VerificationRequest::where('company_id', $company->id)->latest()->first();

            // if ($existingRequest && !in_array($existingRequest->status, [RequestStatus::Rejected->value])) {
            //     throw new DomainException(__('messages.verification_failed'));
            // }

            $this->fileService->uploadFile($file1, FileType::Commercial_Register->value, $company->id);
            $this->fileService->uploadFile($file2, FileType::License->value, $company->id);

            $newRequest = VerificationRequest::create([
                'company_id'   => $company->id,
                'status'       => RequestStatus::Pending->value,
                'submitted_at' => now(),
            ]);
            $user->update(['account_status' => AccountStatus::ACTIVE->value]);

            User::all()->each(function ($user) use ($company) {
                $user->notify(new VerificationRequested($company->company_name , "/admin/verifications/"));
            });

            DB::commit();

            return $newRequest;

        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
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

    public function availibleStatus($company , $status)
    {
        $company->is_available = $status;
        $company->save();

        // this to return the true vlaue of the available in the enum
        $status = ($status == 0 ? $status = 7 : $status = 6); 
        return strtoupper(AccountStatus::getLabel((int) $status));
    }

    public function save(ShippingCompanyUser $user, string $token, string $platform , string $device_id): DeviceToken
    {
        return $user->deviceTokens()->updateOrCreate(['device_id' => $device_id], 
            [
                'token' => $token,
                'platform' => $platform,
                'device_id' => $device_id
            ]
        );
    }
}