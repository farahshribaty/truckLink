<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use Illuminate\Http\JsonResponse;
use App\Services\TransferredMaterialService;
use App\Http\Resources\ShippingCompany\MaterialResource;

class TransferredMaterialController extends Controller
{
        /**
     * Create a new controller instance.
     */
    public function __construct(private TransferredMaterialService $materialService)
    {
    }
    
    /**
     * Display a listing of materials.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->only(['search', 'sort_by', 'sort_direction', 'per_page']);
            $materials = $this->materialService->getAllMaterials($filters)->paginate($request->perPage ?? 10);

            return ResponseHelper::success('messages.materials_fetched', MaterialResource::collection($materials)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.materials_fetch_failed', errors: $e->getMessage());
        }
    }
    
   
    /**
     * Get materials for dropdown.
     *
     * @return JsonResponse
     */
    public function getDropdownOptions()
    {
        try {
            $materials = $this->materialService->getMaterialsForDropdown();

            return ResponseHelper::success('messages.materials_fetched', MaterialResource::collection($materials));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.materials_fetch_failed', errors: $e->getMessage());
        }
    }
}

