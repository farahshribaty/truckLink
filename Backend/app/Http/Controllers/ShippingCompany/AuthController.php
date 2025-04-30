<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\FileRequest;
use App\Http\Requests\ShippingCompany\ForgetPasswordRequest;
use App\Http\Requests\ShippingCompany\LoginRequest;
use App\Http\Requests\ShippingCompany\RegisterRequest;
use App\Http\Requests\ShippingCompany\ResetPasswordRequest;
use App\Http\Resources\ShippingCompany\UserResource;
use App\Services\ShippingCompany\AuthService;
use App\Services\ShippingCompany\FileService;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService , private FileService $fileService) {
    }
    
    public function register(RegisterRequest $request )
    {
        $userData = $request->userData();
        $companyData = $request->companyData();
        $companyMaterial = $request->companyMaterial();

        [$user , $accessToken] = $this->authService->register($userData, $companyData , $companyMaterial);
        $user->load('shippingCompany');
        return ResponseHelper::success(data: ['user' => new UserResource($user) ,'accessToken' => $accessToken]);
    }

    public function login(LoginRequest $request)
    {
        $accessToken = $this->authService->login($request->validated());
        return ResponseHelper::success(data: ['accessToken' => $accessToken]);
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
        $user = auth()->user()->load(['shippingCompany']);
        return ResponseHelper::success(data: new UserResource($user));
    }

    public function makeVerifyRequest(FileRequest $request)
    {
        $company = auth()->user()->shippingCompany;
        $record = $this->fileService->uploadFile($request->file('file') , $request->fileType ,$company->id);
        if($record){
            $this->authService->makeVerifyRequest(auth()->user());
        }
        return ResponseHelper::success(data : $record);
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

}
