<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\MaterialRequest;
use App\Http\Resources\ShippingCompany\MaterialResource;
use App\Services\TransferredMaterialService;
use Illuminate\Http\JsonResponse;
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
    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'sort_by', 'sort_direction', 'per_page']);
        // Service now returns JsonResponse directly
        return $this->materialService->getAllMaterials($filters);
    }
    
   
    /**
     * Get materials for dropdown.
     *
     * @return JsonResponse
     */
    public function getDropdownOptions(): JsonResponse
    {
        // Service now returns JsonResponse directly
        return $this->materialService->getMaterialsForDropdown();
    }
}

