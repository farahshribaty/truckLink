<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveDeviceTokenRequest;
use App\Http\Requests\ShippingCompany\FileRequest;
use App\Http\Requests\ShippingCompany\ForgetPasswordRequest;
use App\Http\Requests\ShippingCompany\LoginRequest;
use App\Http\Requests\ShippingCompany\RegisterRequest;
use App\Http\Requests\ShippingCompany\ResetPasswordRequest;
use App\Http\Requests\ShippingCompany\UpdateProfileRequest;
use App\Http\Resources\NotificationResource;
use App\Http\Resources\ShippingCompany\CompanyInfoResource;
use App\Http\Resources\ShippingCompany\UserResource;
use App\Models\Notification;
use App\Models\ShippingCompanyUser;
use App\Services\ShippingCompany\AuthService;
use App\Services\ShippingCompany\FileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Exception;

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
            $loginData = $this->authService->login($request->validated());
            return ResponseHelper::success(data: $loginData);
        }catch(Exception $e){
            return ResponseHelper::error(errors: $e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        $user = auth('shipping')->user();
        if ($user) {
            $user->deviceTokens()
            ->where('device_id', $request->header('X-Device-ID'))->delete();

            $user->tokens()->where('name', 'shipping')->delete();
        }
        return ResponseHelper::success('messages.logged_out');
    }

    public function profile()
    {
        $user = ShippingCompanyUser::with([
            'shippingCompany' => function ($q) {
                $q->with(['branches.city','materials','files' => function($qu){
                    $qu->orderByDesc('uploaded_at')->limit(2);
                }])->withCount(['shipments as orders_number','offers as offers_number']);
            },
            'manager.shippingCompany' => function ($q) {
                $q->with(['branches.city','materials','files' => function($qu){
                    $qu->orderByDesc('uploaded_at')->limit(2);
                }])->withCount(['shipments as orders_number','offers as offers_number']);
            }])->find(auth('shipping')->id());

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
        try{
            $user = auth()->guard('shipping')->user();
            $user = $this->authService->updateProfile($request ,$user);
            return ResponseHelper::success(data: ['user' => new UserResource($user)]);
        }catch(Exception $e){
            return ResponseHelper::error('messages.company_fetch_failed',errors:$e->getMessage());
        }
    }

    public function makeVerifyRequest(FileRequest $request)
    {
        $user = auth('shipping')->user();
        $company = $user->shippingCompany;

        try {
            $this->authService->handleVerificationRequest($request->file('Commercial_Register'),$request->file('License'),$company,$user);
            return ResponseHelper::success();
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.failed',errors: $e->getMessage());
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
            return ResponseHelper::success('messages.account_status_to_'. $statusLabel);
        } catch (\Exception $th) {
            return ResponseHelper::error('employee_status_update_failed', errors: $th->getMessage());
        }
    }

    public function saveToken(SaveDeviceTokenRequest $request)
    {
        $user = auth('shipping')->user(); 
        $deviceToken = $this->authService->save($user,$request->token,$request->platform,$request->device_id);

        return ResponseHelper::success('messages.device_token_saved' , $deviceToken);
    }

    public function getAllNotifications()
    {
        $notifications = Notification::all();
        return NotificationResource::collection($notifications);
    }

}
