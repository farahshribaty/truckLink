<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\CompanyInformationRequset;
use App\Http\Requests\ShippingCompany\LoginRequest;
use App\Http\Requests\ShippingCompany\RegisterRequest;
use App\Http\Resources\ShippingCompany\UserResource;
use App\Services\ShippingCompany\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(private AuthService $authService) {
    }
    
    public function register(RegisterRequest $request )
    {
        $userData = $request->userData();
        $companyData = $request->companyData();

        $user = $this->authService->register($userData, $companyData);
        return ResponseHelper::success(data: new UserResource($user));
    }

   

    public function login(LoginRequest $request)
    {
        $accessToken = $this->authService->login($request->validated());
        return ResponseHelper::success(data: ['access-token' => $accessToken]);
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


}
