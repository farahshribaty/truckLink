<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryAuthService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use App\Models\Factory;
use App\Models\FactoryFile;

class AdminFactoryManagementController extends Controller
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
     * Get all factories pending verification.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPendingVerifications(Request $request)
    {
        try {
            $lang = $request->input('lang', 'en');
            
            // Get pending verification requests
            $factories = Factory::with(['user', 'addresses'])
                ->where('active_status', true)
                ->whereHas('user', function($query) {
                    $query->where('is_verified', false);
                })
                ->paginate(10);
                
            $message = $lang === 'ar'
                ? 'تم جلب طلبات التحقق بنجاح'
                : 'Verification requests fetched successfully';
                
            return ResponseHelper::success($message, [
                'factories' => $factories,
                'total' => $factories->total(),
                'per_page' => $factories->perPage(),
                'current_page' => $factories->currentPage(),
                'last_page' => $factories->lastPage(),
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
            
            $result = $this->factoryAuthService->verifyFactory(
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
            
            $result = $this->factoryAuthService->blockFactoryUser(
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
            
            $result = $this->factoryAuthService->unblockFactoryUser(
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
                'sort_by' => $request->input('sort_by', 'created_at'),
                'sort_dir' => $request->input('sort_dir', 'desc'),
                'per_page' => $request->input('per_page', 10),
            ];
            
            // Query for factories
            $query = Factory::with(['user', 'addresses']);
            
            // Apply filters
            if (isset($filters['active_status']) && $filters['active_status'] !== '') {
                $query->where('active_status', $filters['active_status']);
            }
            
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function($q) use ($search) {
                    $q->where('factory_name', 'LIKE', "%{$search}%")
                      ->orWhere('description', 'LIKE', "%{$search}%")
                      ->orWhereHas('user', function($uq) use ($search) {
                          $uq->where('first_name', 'LIKE', "%{$search}%")
                            ->orWhere('last_name', 'LIKE', "%{$search}%")
                            ->orWhere('user_name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                      });
                });
            }
            
            if (!empty($filters['city_id'])) {
                $query->whereHas('addresses', function($q) use ($filters) {
                    $q->where('city_id', $filters['city_id']);
                });
            }
            
            // Sort results
            $query->orderBy($filters['sort_by'], $filters['sort_dir']);
            
            // Paginate results
            $factories = $query->paginate($filters['per_page']);
            
            $message = $lang === 'ar'
                ? 'تم جلب المصانع بنجاح'
                : 'Factories fetched successfully';
                
            return ResponseHelper::success($message, [
                'factories' => $factories,
                'total' => $factories->total(),
                'per_page' => $factories->perPage(),
                'current_page' => $factories->currentPage(),
                'last_page' => $factories->lastPage(),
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
            
            $factory = Factory::with([
                'user', 
                'addresses.city',
                'employees'
            ])->findOrFail($factoryId);
            
            // Get commercial records
            $commercialRecords = FactoryFile::where('factory_user_id', $factory->user->id)
                ->where('file_type', 'commercial_record')
                ->get();
            
            $message = $lang === 'ar'
                ? 'تم جلب تفاصيل المصنع بنجاح'
                : 'Factory details fetched successfully';
                
            return ResponseHelper::success($message, [
                'factory' => $factory,
                'commercial_records' => $commercialRecords,
            ]);
        } catch (Exception $e) {
            return ResponseHelper::error(
                $lang === 'ar' ? 'فشل في جلب تفاصيل المصنع' : 'Failed to fetch factory details', 
                null, 
                ['error' => $e->getMessage()]
            );
        }
    }
}