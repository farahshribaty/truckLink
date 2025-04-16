<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use Illuminate\Validation\ValidationException;

class AdminAuthController extends Controller
{
    protected $adminAuthService;
    
    /**
     * Create a new controller instance.
     *
     * @param AdminAuthService $adminAuthService
     */
    public function __construct(AdminAuthService $adminAuthService)
    {
        $this->adminAuthService = $adminAuthService;
    }
    
    /**
     * Login a super admin.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validated = $request->validate([
                'email' => 'required|email',
                'password' => 'required|string|min:8',
            ]);
            
            $result = $this->adminAuthService->login(
                $validated['email'],
                $validated['password'],
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
                'token' => $result['token']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تسجيل الدخول' : 'Failed to login',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Logout the authenticated admin.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('api')->user();
            
            $result = $this->adminAuthService->logout($user, $lang);
            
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
     * Create a new super admin.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createSuperAdmin(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255|unique:users,email',
                'password' => 'required|string|min:8|confirmed',
                'phone' => 'nullable|string|max:20',
            ]);
            
            $result = $this->adminAuthService->createSuperAdmin($validated, $lang);
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في إنشاء المشرف' : 'Failed to create super admin',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Update the authenticated admin's profile.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('api')->user();
            
            // Validate request
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|max:255|unique:users,email,' . $user->id,
                'phone' => 'nullable|string|max:20',
            ]);
            
            $result = $this->adminAuthService->updateProfile($user, $validated, $lang);
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تحديث الملف الشخصي' : 'Failed to update profile',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Change the authenticated admin's password.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function changePassword(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('api')->user();
            
            // Validate request
            $validated = $request->validate([
                'current_password' => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);
            
            $result = $this->adminAuthService->changePassword(
                $user,
                $validated['current_password'],
                $validated['password'],
                $lang
            );
            
            return ResponseHelper::success($result['message']);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تغيير كلمة المرور' : 'Failed to change password',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Request password reset.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function forgotPassword(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validated = $request->validate([
                'email' => 'required|email',
            ]);
            
            $result = $this->adminAuthService->forgotPassword($validated['email'], $lang);
            
            return ResponseHelper::success($result['message']);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في طلب إعادة تعيين كلمة المرور' : 'Failed to request password reset',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Reset password.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetPassword(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validated = $request->validate([
                'email' => 'required|email',
                'token' => 'required|string',
                'password' => 'required|string|min:8|confirmed',
            ]);
            
            $result = $this->adminAuthService->resetPassword(
                $validated['email'],
                $validated['token'],
                $validated['password'],
                $lang
            );
            
            return ResponseHelper::success($result['message']);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في إعادة تعيين كلمة المرور' : 'Failed to reset password',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get all super admins.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllAdmins(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminAuthService->getAllAdmins($lang);
            
            return ResponseHelper::success($result['message'], [
                'admins' => $result['admins']
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب المشرفين' : 'Failed to fetch admins',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Toggle admin active status.
     *
     * @param int $adminId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function toggleAdminStatus(int $adminId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validated = $request->validate([
                'is_active' => 'required|boolean',
            ]);
            
            $result = $this->adminAuthService->toggleAdminStatus(
                $adminId,
                $validated['is_active'],
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'admin' => $result['admin']
            ]);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تغيير حالة المشرف' : 'Failed to toggle admin status',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Delete an admin.
     *
     * @param int $adminId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAdmin(int $adminId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminAuthService->deleteAdmin($adminId, $lang);
            
            return ResponseHelper::success($result['message']);
        } catch (ValidationException $e) {
            return ResponseHelper::error(
                $e->getMessage(),
                null,
                $e->errors()
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في حذف المشرف' : 'Failed to delete admin',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get authenticated admin profile.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProfile(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('api')->user();
            
            if (!$user) {
                throw new Exception($lang === 'ar' ? 'المستخدم غير مصرح به' : 'User is not authenticated');
            }
            
            return ResponseHelper::success(
                $lang === 'ar' ? 'تم جلب الملف الشخصي بنجاح' : 'Profile fetched successfully',
                ['user' => $user]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب الملف الشخصي' : 'Failed to fetch profile',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Check if a user is already authenticated.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkAuth(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $user = Auth::guard('api')->user();
            
            if (!$user) {
                return ResponseHelper::error(
                    $lang === 'ar' ? 'المستخدم غير مصرح به' : 'User is not authenticated',
                    401
                );
            }
            
            return ResponseHelper::success(
                $lang === 'ar' ? 'المستخدم مصرح به' : 'User is authenticated',
                ['user' => $user]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في التحقق من المصادقة' : 'Failed to check authentication',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
}