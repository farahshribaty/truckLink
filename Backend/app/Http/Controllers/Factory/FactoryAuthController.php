<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Authentication\Factory\LoginRequest;
use App\Http\Requests\Authentication\Factory\RegisterRequest;
use App\Http\Requests\Authentication\Factory\ForgotPasswordRequest;
use App\Http\Requests\Authentication\Factory\ResetPasswordRequest;
use App\Http\Requests\Authentication\Factory\ChangePasswordRequest;
use App\Http\Requests\Authentication\Factory\UpdateProfileRequest;
use App\Http\Requests\Authentication\Factory\AddressRequest;
use App\Http\Requests\Authentication\Factory\EmployeeRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class FactoryAuthController extends Controller
{
    protected $factoryAuthService;
    
    /**
     * Create a new controller instance.
     *
     * @param FactoryAuthService $factoryAuthService
     */
    public function __construct(FactoryAuthService $factoryAuthService)
    {
        $this->factoryAuthService = $factoryAuthService;
    }
    
    /**
     * Register a new factory account.
     *
     * @param RegisterRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(RegisterRequest $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Prepare user data
            $userData = [
                'first_name' => $request->first_name,
                'last_name' => $request->last_name,
                'user_name' => $request->user_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->password,
            ];
            
            // Prepare factory data
            $factoryData = [
                'factory_name' => $request->factory_name,
                'contact_person' => $request->contact_person,
                'address' => $request->address,
            ];
            
            // Prepare address data if provided
            $addressData = null;
            if ($request->has('city_id') && $request->has('latitude') && $request->has('longitude')) {
                $addressData = [
                    'city_id' => $request->city_id,
                    'latitude' => $request->latitude,
                    'longitude' => $request->longitude,
                    'address' => $request->address,
                    'is_main' => true,
                ];
            }
            
            // Register the factory
            $result = $this->factoryAuthService->register(
                $userData,
                $factoryData,
                $addressData,
                $request->hasFile('commercial_record') ? $request->file('commercial_record') : null,
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
                'factory' => $result['factory'],
                'token' => $result['token']
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تسجيل المصنع' : 'Failed to register factory', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Login a factory user.
     *
     * @param LoginRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->factoryAuthService->login(
                $request->username,
                $request->password,
                $lang
            );
            
            $message = $lang === 'ar'
                ? 'تم تسجيل الدخول بنجاح'
                : 'Logged in successfully';
                
            return ResponseHelper::success($message, $result);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تسجيل الدخول' : 'Failed to login', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Logout the authenticated user.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->logout($user, $lang);
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تسجيل الخروج' : 'Failed to logout', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Request password reset.
     *
     * @param ForgotPasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function forgotPassword(ForgotPasswordRequest $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->factoryAuthService->forgotPassword([
                'email' => $request->email,
                'user_name' => $request->user_name,
            ], $lang);
            
            return ResponseHelper::success($result['message'], ['email' => $result['email']]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في إرسال رمز إعادة التعيين' : 'Failed to send reset code', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Reset password.
     *
     * @param ResetPasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetPassword(ResetPasswordRequest $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->factoryAuthService->resetPassword([
                'email' => $request->email,
                'verification_code' => $request->verification_code,
                'new_password' => $request->new_password,
            ], $lang);
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تغيير كلمة المرور' : 'Failed to change password', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Change password of authenticated user.
     *
     * @param ChangePasswordRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function changePassword(ChangePasswordRequest $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->changePassword($user, [
                'old_password' => $request->old_password,
                'new_password' => $request->new_password,
            ], $lang);
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تغيير كلمة المرور' : 'Failed to change password', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get authenticated user profile.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->getFactoryProfile($user, $lang);
            
            $message = $lang === 'ar'
                ? 'تم جلب الملف الشخصي بنجاح'
                : 'Profile fetched successfully';
                
            return ResponseHelper::success($message, $result);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب الملف الشخصي' : 'Failed to fetch profile', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get verification status.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getVerificationStatus(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->getVerificationStatus($user, $lang);
            
            return ResponseHelper::success($result['verification_message'], $result);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب حالة التحقق' : 'Failed to fetch verification status', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Update authenticated user profile.
     *
     * @param UpdateProfileRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(UpdateProfileRequest $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            // Prepare user data
            $userData = $request->only([
                'first_name',
                'last_name',
                'phone',
                'email',
            ]);
            
            // Prepare factory data if user is admin
            $factoryData = null;
            if ($user->is_admin && $user->factory) {
                $factoryData = $request->only([
                    'factory_name',
                    'contact_person',
                    'address',
                ]);
            }
            
            $result = $this->factoryAuthService->updateProfile($user, $userData, $factoryData, $lang);
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
                'factory' => $result['factory']
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تحديث الملف الشخصي' : 'Failed to update profile', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Delete authenticated user account.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAccount(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->deleteAccount($user, $lang);
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في حذف الحساب' : 'Failed to delete account', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload commercial record for verification.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadCommercialRecord(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('factory')->user();
            
            // Validate request
            $request->validate([
                'commercial_record' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ]);
            
            $file = $this->factoryAuthService->uploadCommercialRecord(
                $user->id,
                $request->file('commercial_record'),
                $lang
            );
            
            $message = $lang === 'ar'
                ? 'تم رفع السجل التجاري بنجاح. سيتم مراجعته قريبًا لتفعيل الحساب.'
                : 'Commercial record uploaded successfully. It will be reviewed soon to activate your account.';
                
                return ResponseHelper::success($message, ['file' => $file]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في رفع السجل التجاري' : 'Failed to upload commercial record', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Add a new address for factory.
         *
         * @param AddressRequest $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function addAddress(AddressRequest $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $user = Auth::guard('factory')->user();
                
                // Check if user has a factory
                if (!$user->factory) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك مصنع مرتبط بحسابك'
                        : 'You do not have a factory associated with your account';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->addFactoryAddress(
                    $user->factory,
                    $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main']),
                    $lang
                );
                
                return ResponseHelper::success($result['message'], ['address' => $result['address']]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في إضافة العنوان' : 'Failed to add address', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Update an existing address.
         *
         * @param int $addressId
         * @param AddressRequest $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function updateAddress(int $addressId, AddressRequest $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $user = Auth::guard('factory')->user();
                
                // Check if user has a factory
                if (!$user->factory) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك مصنع مرتبط بحسابك'
                        : 'You do not have a factory associated with your account';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->updateFactoryAddress(
                    $user->factory,
                    $addressId,
                    $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main']),
                    $lang
                );
                
                return ResponseHelper::success($result['message'], ['address' => $result['address']]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في تحديث العنوان' : 'Failed to update address', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Delete an address.
         *
         * @param int $addressId
         * @param Request $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function deleteAddress(int $addressId, Request $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $user = Auth::guard('factory')->user();
                
                // Check if user has a factory
                if (!$user->factory) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك مصنع مرتبط بحسابك'
                        : 'You do not have a factory associated with your account';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->deleteFactoryAddress(
                    $user->factory,
                    $addressId,
                    $lang
                );
                
                return ResponseHelper::success($result['message'], [
                    'new_main_address_id' => $result['new_main_address_id']
                ]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في حذف العنوان' : 'Failed to delete address', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Register a new employee.
         *
         * @param EmployeeRequest $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function registerEmployee(EmployeeRequest $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $admin = Auth::guard('factory')->user();
                
                // Check if user is admin
                if (!$admin->is_admin) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك صلاحية لإنشاء موظفين'
                        : 'You do not have permission to create employees';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->registerEmployee(
                    $admin,
                    $request->only([
                        'user_name',
                        'password',
                        'first_name',
                        'last_name',
                        'phone',
                        'email',
                    ]),
                    $lang
                );
                
                return ResponseHelper::success($result['message'], ['user' => $result['user']]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في إنشاء حساب الموظف' : 'Failed to create employee account', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Update an employee.
         *
         * @param int $employeeId
         * @param EmployeeRequest $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function updateEmployee(int $employeeId, EmployeeRequest $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $admin = Auth::guard('factory')->user();
                
                // Check if user is admin
                if (!$admin->is_admin) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك صلاحية لتعديل بيانات الموظفين'
                        : 'You do not have permission to update employee information';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->updateEmployee(
                    $admin,
                    $employeeId,
                    $request->only([
                        'user_name',
                        'password',
                        'first_name',
                        'last_name',
                        'phone',
                        'email',
                    ]),
                    $lang
                );
                
                return ResponseHelper::success($result['message'], ['user' => $result['user']]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في تعديل بيانات الموظف' : 'Failed to update employee information', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Delete an employee account.
         *
         * @param int $employeeId
         * @param Request $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function deleteEmployee(int $employeeId, Request $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $admin = Auth::guard('factory')->user();
                
                // Check if user is admin
                if (!$admin->is_admin) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك صلاحية لحذف موظفين'
                        : 'You do not have permission to delete employees';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->deleteEmployee(
                    $admin,
                    $employeeId,
                    $lang
                );
                
                return ResponseHelper::success($result['message']);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في حذف حساب الموظف' : 'Failed to delete employee account', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Get all employees for factory.
         *
         * @param Request $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function getEmployees(Request $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $admin = Auth::guard('factory')->user();
                
                // Check if user is admin
                if (!$admin->is_admin) {
                    $message = $lang === 'ar'
                        ? 'ليس لديك صلاحية لعرض الموظفين'
                        : 'You do not have permission to view employees';
                    return ResponseHelper::error($message, null, [], 403);
                }
                
                $result = $this->factoryAuthService->getEmployees($admin, $lang);
                
                $message = $lang === 'ar'
                    ? 'تم جلب الموظفين بنجاح'
                    : 'Employees fetched successfully';
                    
                return ResponseHelper::success($message, $result);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في جلب الموظفين' : 'Failed to fetch employees', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
        
        /**
         * Set employee active status.
         *
         * @param int $employeeId
         * @param Request $request
         * @return \Illuminate\Http\JsonResponse
         */
        public function setEmployeeActiveStatus(int $employeeId, Request $request)
        {
            try {
                $lang = $request->input('lang', 'en');
                $admin = Auth::guard('factory')->user();
                
                // Validate request
                $request->validate([
                    'active' => 'required|boolean',
                ]);
                
                $result = $this->factoryAuthService->setEmployeeActiveStatus(
                    $admin,
                    $employeeId,
                    $request->active,
                    $lang
                );
                
                return ResponseHelper::success($result['message'], ['user' => $result['user']]);
            } catch (Exception $e) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'فشل في تغيير حالة الموظف' : 'Failed to change employee status', 
                    null, 
                    ['error' => $e->getMessage()]
                );
            }
        }
    }