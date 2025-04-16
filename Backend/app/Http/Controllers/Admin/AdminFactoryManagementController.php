<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use App\Services\Admin\FactoriesManagementService;
use Illuminate\Support\Facades\Auth;
use Exception;
use App\Models\Factory;
use App\Models\FactoryFile;
use Illuminate\Support\Facades\Storage;

class AdminFactoryManagementController extends Controller
{
    protected $adminFactoryService;
    
    /**
     * Create a new controller instance.
     *
     * @param FactoriesManagementService $adminFactoryService
     */
    public function __construct(FactoriesManagementService $adminFactoryService)
    {
        $this->adminFactoryService = $adminFactoryService;
    }
    
    /**
     * Get all factories pending verification.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPendingVerifications(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $options = [
                'per_page' => $request->input('per_page', 10),
                'page' => $request->input('page', 1),
            ];
            
            $result = $this->adminFactoryService->getPendingVerifications($options, $lang);
            
            return ResponseHelper::success($result['message'], [
                'factories' => $result['factories'],
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب طلبات التحقق' : 'Failed to fetch verification requests', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Verify a factory.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function verifyFactory(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validatedData = $request->validate([
                'approved' => 'required|boolean',
                'notes' => 'nullable|string|max:500',
            ]);
            
            $result = $this->adminFactoryService->verifyFactory(
                $factoryId,
                $validatedData['approved'],
                $validatedData['notes'] ?? null,
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'factory' => $result['factory'],
                'admin' => $result['admin'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في عملية التحقق' : 'Verification process failed', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Block a factory user.
     *
     * @param int $userId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function blockUser(int $userId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validatedData = $request->validate([
                'reason' => 'nullable|string|max:500',
            ]);
            
            $result = $this->adminFactoryService->blockFactoryUser(
                $userId,
                $validatedData['reason'] ?? null,
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في حظر المستخدم' : 'Failed to block user', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Unblock a factory user.
     *
     * @param int $userId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function unblockUser(int $userId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->unblockFactoryUser(
                $userId,
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'user' => $result['user'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في إلغاء حظر المستخدم' : 'Failed to unblock user', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get all factories with filtering.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAllFactories(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $filters = [
                'active_status' => $request->input('active_status'),
                'search' => $request->input('search'),
                'city_id' => $request->input('city_id'),
                'is_verified' => $request->input('is_verified'),
                'sort_by' => $request->input('sort_by', 'created_at'),
                'sort_dir' => $request->input('sort_dir', 'desc'),
                'per_page' => $request->input('per_page', 10),
            ];
            
            $result = $this->adminFactoryService->getAllFactories($filters, $lang);
            
            return ResponseHelper::success($result['message'], [
                'factories' => $result['factories'],
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب المصانع' : 'Failed to fetch factories', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory details.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryDetails(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->getFactoryDetails($factoryId, $lang);
            
            return ResponseHelper::success($result['message'], [
                'factory' => $result['factory'],
                'commercial_records' => $result['commercial_records'],
                'verification_status' => $result['verification_status'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب تفاصيل المصنع' : 'Failed to fetch factory details', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
 /**
     * Get factory rejection history.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getRejectionHistory(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->getFactoryRejectionHistory($factoryId, $lang);
            
            return ResponseHelper::success($result['message'], [
                'rejections' => $result['rejections'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب سجل الرفض' : 'Failed to fetch rejection history', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Export factory data as CSV.
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function exportFactoriesData(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $filters = [
                'active_status' => $request->input('active_status'),
                'is_verified' => $request->input('is_verified'),
                'city_id' => $request->input('city_id'),
                'search' => $request->input('search'),
            ];
            
            $result = $this->adminFactoryService->exportFactoriesData($filters, $lang);
            
            return response()->download($result['file_path'], $result['file_name'])
                ->deleteFileAfterSend(true);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تصدير بيانات المصانع' : 'Failed to export factories data', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * View factory statistics.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryStatistics(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            $period = $request->input('period', 'month'); // day, week, month, year
            
            $result = $this->adminFactoryService->getFactoryStatistics($period, $lang);
            
            return ResponseHelper::success($result['message'], [
                'statistics' => $result['statistics'],
                'period' => $period,
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب إحصائيات المصانع' : 'Failed to fetch factory statistics', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory commercial records.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryCommercialRecords(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->getFactoryCommercialRecords($factoryId, $lang);
            
            return ResponseHelper::success($result['message'], [
                'commercial_records' => $result['commercial_records'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب السجلات التجارية' : 'Failed to fetch commercial records', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * View factory document.
     *
     * @param int $fileId
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function viewFactoryDocument(int $fileId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $file = FactoryFile::findOrFail($fileId);
            
            if (!Storage::exists($file->file_path)) {
                throw new Exception($lang === 'ar' ? 'الملف غير موجود' : 'File not found');
            }
            
            return response()->file(storage_path('app/' . $file->file_path));
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في عرض الملف' : 'Failed to view document', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Download factory document.
     *
     * @param int $fileId
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\JsonResponse
     */
    public function downloadFactoryDocument(int $fileId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $file = FactoryFile::findOrFail($fileId);
            
            if (!Storage::exists($file->file_path)) {
                throw new Exception($lang === 'ar' ? 'الملف غير موجود' : 'File not found');
            }
            
            return response()->download(storage_path('app/' . $file->file_path));
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في تحميل الملف' : 'Failed to download document', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory notifications.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryNotifications(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->getFactoryNotifications($factoryId, $lang);
            
            return ResponseHelper::success($result['message'], [
                'notifications' => $result['notifications'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب الإشعارات' : 'Failed to fetch notifications', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Send notification to factory.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendFactoryNotification(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validatedData = $request->validate([
                'title' => 'required|string|max:255',
                'message' => 'required|string|max:1000',
                'type' => 'nullable|string|max:50',
            ]);
            
            $result = $this->adminFactoryService->sendFactoryNotification(
                $factoryId,
                $validatedData['title'],
                $validatedData['message'],
                $validatedData['type'] ?? 'admin_message',
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'notification' => $result['notification'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في إرسال الإشعار' : 'Failed to send notification', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory employees.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryEmployees(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->getFactoryEmployees(
                $factoryId,
                [
                    'is_active' => $request->input('is_active'),
                    'is_blocked' => $request->input('is_blocked'),
                    'search' => $request->input('search'),
                    'sort_by' => $request->input('sort_by', 'created_at'),
                    'sort_dir' => $request->input('sort_dir', 'desc'),
                    'per_page' => $request->input('per_page', 10),
                ],
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'employees' => $result['employees'],
                'factory' => $result['factory'],
                'total' => $result['total'],
                'per_page' => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page' => $result['last_page'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب موظفي المصنع' : 'Failed to fetch factory employees', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Add notification to employee.
     *
     * @param int $userId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendEmployeeNotification(int $userId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Validate request
            $validatedData = $request->validate([
                'title' => 'required|string|max:255',
                'message' => 'required|string|max:1000',
                'type' => 'nullable|string|max:50',
            ]);
            
            $result = $this->adminFactoryService->sendEmployeeNotification(
                $userId,
                $validatedData['title'],
                $validatedData['message'],
                $validatedData['type'] ?? 'admin_message',
                $lang
            );
            
            return ResponseHelper::success($result['message'], [
                'notification' => $result['notification'],
                'user' => $result['user'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في إرسال الإشعار' : 'Failed to send notification', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get factory addresses.
     *
     * @param int $factoryId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getFactoryAddresses(int $factoryId, Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            $result = $this->adminFactoryService->getFactoryAddresses($factoryId, $lang);
            
            return ResponseHelper::success($result['message'], [
                'addresses' => $result['addresses'],
                'factory' => $result['factory'],
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب عناوين المصنع' : 'Failed to fetch factory addresses', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
}