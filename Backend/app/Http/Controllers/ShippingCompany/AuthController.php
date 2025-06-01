<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\FileRequest;
use App\Http\Requests\ShippingCompany\ForgetPasswordRequest;
use App\Http\Requests\ShippingCompany\LoginRequest;
use App\Http\Requests\ShippingCompany\RegisterRequest;
use App\Http\Requests\ShippingCompany\ResetPasswordRequest;
use App\Http\Requests\ShippingCompany\UpdateProfileRequest;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use App\Http\Resources\ShippingCompany\PublicCompanyProfileResource;
use App\Http\Resources\ShippingCompany\UserResource;
use App\Services\ShippingCompany\AuthService;
use App\Services\ShippingCompany\FileService;
use Exception;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService , private FileService $fileService) {
    }
    
    public function register(RegisterRequest $request)
    {
        [$user , $accessToken] = $this->authService->register($request);
        $user->load('shippingCompany');
        return ResponseHelper::success(data: ['user' => new UserResource($user) ,'accessToken' => $accessToken]);
    }

    public function login(LoginRequest $request)
    {
        try{
            $accessToken = $this->authService->login($request->validated());
            return ResponseHelper::success(data: ['accessToken' => $accessToken]);
        }catch(Exception $e){
            return ResponseHelper::error($e->getMessage());
        }
    }

    public function logout()
    {
        $user = auth()->guard('shipping')->user();
        if ($user && $user->token()) {
            $user->token()->revoke();
        }
        return ResponseHelper::success('messages.logged_out');
    }

    public function profile()
    {
        $user = auth()->user()->load(['shippingCompany.branches' ,'shippingCompany.materials']);
        return ResponseHelper::success(data: new UserResource($user));
    }

    public function publicProfile($id)
    {
        try{
            $company = $this->authService->publicProfile($id);
            return ResponseHelper::success(data: new CompanyInfoResource($company));
        } catch (Exception $e){
            return ResponseHelper::error('messages.company_fetch_failed',errors:$e->getMessage());
        }
           
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $this->authService->updateProfile($request);
        return ResponseHelper::success(data: ['user' => new UserResource($user)]);
    }

    public function makeVerifyRequest(FileRequest $request)
    {
        $user = auth()->user();
        $company = $user->shippingCompany;

        try {
            $result = $this->authService->handleVerificationRequest($request->file('Commercial_Register'),$request->file('License'),
                $company,$user);

            return ResponseHelper::success();

        } catch (\DomainException $e) {
            return ResponseHelper::error($e->getMessage());

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.failed', 500);
        }
    }   

    public function forgetPassword(ForgetPasswordRequest $request)
    {
        $this->authService->forgetPassword($request->validated());
        return ResponseHelper::success('passwords.sent');
    }
    
    public function resetPassword(ResetPasswordRequest $request)
    {
        $this->authService->resetPassword($request->validated());
        return ResponseHelper::success('passwords.reset');
    }

    public function changeAvailability($status)
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            Validator ::make(['status' => $status],['status' => 'required|in:0,1'])->validate();
            
            $statusLabel = $this->authService->availibleStatus($company , $status);
            return ResponseHelper::success('messages.account_status_to_'. strtoupper($statusLabel));
        } catch (\Exception $th) {
            return ResponseHelper::error('employee_status_update_failed', errors: $th->getMessage());
        }
    }

}
