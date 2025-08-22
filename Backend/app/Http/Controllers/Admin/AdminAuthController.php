<?php

namespace App\Http\Controllers\Admin;

use Exception;
use App\Helpers\ResponseHelper;
use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Admin\AdminRequest;
use App\Services\Admin\AdminAuthService;
use App\Http\Requests\Admin\LoginRequest;
use App\Http\Requests\Admin\ChangePasswordRequest;
use App\Http\Requests\Admin\ForgotPasswordRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Http\Requests\SaveDeviceTokenRequest;
use App\Http\Resources\Admin\AdminResource;
use Illuminate\Http\Request;

class AdminAuthController extends Controller
{
    public function __construct(private AdminAuthService $adminAuthService){}
    
    public function login(LoginRequest $request): JsonResponse
    {
        try{
            [$user , $accessToken] = $this->adminAuthService->login($request->validated());
            return ResponseHelper::success(__('messages.login_success'), ['user' => new AdminResource($user),'accessToken' => $accessToken]);   
        } catch (Exception $e) {
            return ResponseHelper::error(__('messages.login_error'), errors: $e->getMessage());
        }
    }
    
    public function logout(Request $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        return $this->adminAuthService->logout($user ,$request);
    }
    
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = Auth::guard('api')->user();
        return $this->adminAuthService->changePassword(
            $user,
            $request->current_password,
            $request->new_password
        );
    }
    
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->adminAuthService->forgetPassword($request->validated());
        return ResponseHelper::success('passwords.sent');
    }
    
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->adminAuthService->resetPassword($request->validated());
        return ResponseHelper::success('passwords.reset');
    }

    public function createAdmin(AdminRequest $request)
    {
        try{
            $admin = auth()->user();
            $newAdmin = $this->adminAuthService->createAdmin($admin ,$request->validated());
            return ResponseHelper::success('messages.super_admin_created' , AdminResource::make($newAdmin));
        }catch(Exception $e){
            return ResponseHelper::error('messages.super_admin_creation_failed' , errors: $e->getMessage());
        }
    }

    public function updateAdmin(AdminRequest $request, int $adminId)
    {
        try {
            $admin = auth()->user();
            $newAdmin = $this->adminAuthService->updateAdmin($admin ,$adminId, $request->validated());
            return ResponseHelper::success('messages.admin_updated' , AdminResource::make($newAdmin));
        }catch(Exception $e){
            return ResponseHelper::error('messages.admin_updating_failed' , errors: $e->getMessage());
        }
    }

    public function deleteAdmin(int $adminId)
    {
        try {
            $admin = auth()->user();
            $this->adminAuthService->deleteAdmin($admin ,$adminId);
            return ResponseHelper::success('messages.admin_deleted');
        }catch(Exception $e){
            return ResponseHelper::error('messages.admin_deletion_failed' , errors: $e->getMessage());
        }
    }
    
    public function getAllAdmins()
    {
        try{
            $admin = $this->adminAuthService->getAllAdmins();
            return ResponseHelper::success('messages.admins_fetched' , AdminResource::collection($admin)->resource);
        }catch(Exception $e){
            return ResponseHelper::error('messages.admins_fetch_failed' , errors: $e->getMessage());
        }
    }

    public function getProfile()
    {
        try {
            $admin = auth()->user();
            $profile = $this->adminAuthService->getProfile($admin);
            return ResponseHelper::success('messages.profile_fetched', $profile);
        } catch (Exception $e) {
            Log::error('Admin profile error: ' . $e->getMessage());
            return ResponseHelper::error('messages.profile_fetch_failed', errors: $e->getMessage());
        }
    }

    public function updateProfile(Request $request)
    {
        try {
            $admin = auth()->user();
            $profile = $this->adminAuthService->updateProfile($admin, $request->all());
            return 
            ResponseHelper::success('messages.profile_updated', $profile);
        } catch (Exception $e) {
            Log::error('Admin profile update error: ' . $e->getMessage());
            return 
            ResponseHelper::error('messages.profile_update_failed', errors: $e->getMessage());
        }
    }

    public function saveToken(SaveDeviceTokenRequest $request)
    {
        $user = auth('api')->user(); 
        $deviceToken = $this->adminAuthService->save($user,$request->token,$request->platform,$request->device_id);

        return ResponseHelper::success('messages.device_token_saved' , $deviceToken);
    }
}



