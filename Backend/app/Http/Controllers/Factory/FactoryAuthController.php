<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use App\Helpers\LanguageHelper;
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
use Illuminate\Validation\ValidationException;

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
            ];
            
            // Register the factory
            $result = $this->factoryAuthService->register(
                $userData,
                $factoryData,
                $request->hasFile('commercial_record') ? $request->file('commercial_record') : null
            );
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
                'factory' => $result['factory'],
                'token' => $result['token']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تسجيل المصنع',
                'Failed to register factory',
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
            $result = $this->factoryAuthService->login(
                $request->username,
                $request->password
            );
            
            return ResponseHelper::localizedSuccess(
                'تم تسجيل الدخول بنجاح',
                'Logged in successfully',
                $result
            );
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تسجيل الدخول',
                'Failed to login',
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
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->logout($user);
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تسجيل الخروج',
                'Failed to logout',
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
            $result = $this->factoryAuthService->forgotPassword([
                'email' => $request->email
            ]);
            
            // Check if the message indicates success (contains specific success text)
            $isSuccessMessage = str_contains($result['message'], 'تم إرسال رابط') || 
                               str_contains($result['message'], 'sent successfully');
            
            // Force success status to match the message content
            if ($isSuccessMessage) {
                return ResponseHelper::success($result['message'], ['email' => $result['email'] ?? $request->email]);
            } else {
                return ResponseHelper::error(
                    message: $result['message'] ?? 'فشل في إرسال رابط إعادة تعيين كلمة المرور',
                    data: ['email' => $request->email]
                );
            }
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في إرسال رابط إعادة تعيين كلمة المرور',
                'Failed to send password reset link',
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
            $result = $this->factoryAuthService->resetPassword([
                'token' => $request->token,
                'email' => $request->email,
                'password' => $request->password,
            ]);
            
            // Check if the message indicates success (contains specific success text)
            $isSuccessMessage = str_contains($result['message'], 'تم إعادة تعيين') || 
                               str_contains($result['message'], 'reset successfully');
            
            // Force success status to match the message content
            if ($isSuccessMessage) {
                return ResponseHelper::success($result['message']);
            } else {
                return ResponseHelper::error(
                    message: $result['message'] ?? 'فشل في إعادة تعيين كلمة المرور'
                );
            }
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في إعادة تعيين كلمة المرور',
                'Failed to reset password',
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
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->changePassword($user, [
                'old_password' => $request->old_password,
                'new_password' => $request->new_password,
            ]);
            
            return ResponseHelper::success($result['message']);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تغيير كلمة المرور',
                'Failed to change password',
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
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->getFactoryProfile($user);
            
            return ResponseHelper::localizedSuccess(
                'تم جلب الملف الشخصي بنجاح',
                'Profile fetched successfully',
                $result
            );
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في جلب الملف الشخصي',
                'Failed to fetch profile',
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
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->getVerificationStatus($user);
            
            return ResponseHelper::success($result['verification_message'], $result);
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في جلب حالة التحقق',
                'Failed to fetch verification status',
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
            
            $result = $this->factoryAuthService->updateProfile($user, $userData, $factoryData);
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
                'factory' => $result['factory']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تحديث الملف الشخصي',
                'Failed to update profile',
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
            $user = Auth::guard('factory')->user();
            
            $result = $this->factoryAuthService->deleteAccount($user);
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في حذف الحساب',
                'Failed to delete account',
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
            $user = Auth::guard('factory')->user();
            
            // Validate request
            $request->validate([
                'commercial_record' => 'required|file|mimes:jpg,jpeg,png,pdf|max:5120',
            ]);
            
            $file = $this->factoryAuthService->uploadCommercialRecord(
                $user->id,
                $request->file('commercial_record')
            );
            
            return ResponseHelper::localizedSuccess(
                'تم رفع السجل التجاري بنجاح. سيتم مراجعته قريبًا لتفعيل الحساب.',
                'Commercial record uploaded successfully. It will be reviewed soon to activate your account.',
                ['file' => $file]
            );
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في رفع السجل التجاري',
                'Failed to upload commercial record',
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
            $user = Auth::guard('factory')->user();
            
            // Check if user has a factory
            if (!$user->factory) {
                return ResponseHelper::localizedError(
                    'ليس لديك مصنع مرتبط بحسابك',
                    'You do not have a factory associated with your account',
                    null,
                    [],
                    403
                );
            }
            
            $result = $this->factoryAuthService->addFactoryAddress(
                $user->factory,
                $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main'])
            );
            
            return ResponseHelper::success($result['message'], ['address' => $result['address']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في إضافة العنوان',
                'Failed to add address',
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
            $user = Auth::guard('factory')->user();
            
            // Check if user has a factory
            if (!$user->factory) {
                return ResponseHelper::localizedError(
                    'ليس لديك مصنع مرتبط بحسابك',
                    'You do not have a factory associated with your account',
                    null,
                    [],
                    403
                );
            }
            
            $result = $this->factoryAuthService->updateFactoryAddress(
                $user->factory,
                $addressId,
                $request->only(['city_id', 'latitude', 'longitude', 'address', 'is_main'])
            );
            
            return ResponseHelper::success($result['message'], ['address' => $result['address']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تحديث العنوان',
                'Failed to update address',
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
            $user = Auth::guard('factory')->user();
            
            // Check if user has a factory
            if (!$user->factory) {
                return ResponseHelper::localizedError(
                    'ليس لديك مصنع مرتبط بحسابك',
                    'You do not have a factory associated with your account',
                    null,
                    [],
                    403
                );
            }
            
            $result = $this->factoryAuthService->deleteFactoryAddress(
                $user->factory,
                $addressId
            );
            
            return ResponseHelper::success($result['message'], [
                'new_main_address_id' => $result['new_main_address_id']
            ]);
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في حذف العنوان',
                'Failed to delete address',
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
            $admin = Auth::guard('factory')->user();
            $result = $this->factoryAuthService->registerEmployee($admin, $request);
            
            return ResponseHelper::success($result['message'], ['user' => $result['user']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في إنشاء حساب الموظف',
                'Failed to create employee account',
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
            $admin = Auth::guard('factory')->user();
            
            // Check if user is admin
            if (!$admin->is_admin) {
                return ResponseHelper::localizedError(
                    'ليس لديك صلاحية لتعديل بيانات الموظفين',
                    'You do not have permission to update employee information',
                    null,
                    [],
                    403
                );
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
                ])
            );
            
            return ResponseHelper::success($result['message'], ['user' => $result['user']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تعديل بيانات الموظف',
                'Failed to update employee information',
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
            $admin = Auth::guard('factory')->user();
            
            // Check if user is admin
            if (!$admin->is_admin) {
                return ResponseHelper::localizedError(
                    'ليس لديك صلاحية لحذف موظفين',
                    'You do not have permission to delete employees',
                    null,
                    [],
                    403
                );
            }
            
            $result = $this->factoryAuthService->deleteEmployee(
                $admin,
                $employeeId
            );
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في حذف حساب الموظف',
                'Failed to delete employee account',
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
            $admin = Auth::guard('factory')->user();
            
            // Check if user is admin
            if (!$admin->is_admin) {
                return ResponseHelper::localizedError(
                    'ليس لديك صلاحية لعرض الموظفين',
                    'You do not have permission to view employees',
                    null,
                    [],
                    403
                );
            }
            
            $result = $this->factoryAuthService->getEmployees($admin);
            
            return ResponseHelper::localizedSuccess(
                'تم جلب الموظفين بنجاح',
                'Employees fetched successfully',
                $result
            );
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في جلب الموظفين',
                'Failed to fetch employees',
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
            $admin = Auth::guard('factory')->user();
            
            // Validate request
            $request->validate([
                'active' => 'required|boolean',
            ]);
            
            $result = $this->factoryAuthService->setEmployeeActiveStatus(
                $admin,
                $employeeId,
                $request->active
            );
            
            return ResponseHelper::success($result['message'], ['user' => $result['user']]);
        } catch (ValidationException $e) {
            return ResponseHelper::validationError($e->errors());
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تغيير حالة الموظف',
                'Failed to change employee status',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
}