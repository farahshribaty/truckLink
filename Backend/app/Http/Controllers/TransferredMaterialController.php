<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\MaterialRequest;
use App\Http\Resources\ShippingCompany\MaterialResource;
use App\Services\TransferredMaterialService;
use Illuminate\Http\Request;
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
     * Store a newly created material.
     *
     * @param MaterialRequest $request
     * @return JsonResponse
     */
    public function store(MaterialRequest $request): JsonResponse
    {
        // Service now returns JsonResponse directly
        return $this->materialService->createMaterial($request->validated());
    }
    
    /**
     * Display the specified material.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // Service now returns JsonResponse directly
        return $this->materialService->getMaterialById($id);
    }
    
    /**
     * Update the specified material.
     *
     * @param MaterialRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(MaterialRequest $request, $id): JsonResponse
    {
        // Service now returns JsonResponse directly
        return $this->materialService->updateMaterial($id, $request->validated());
    }
    
    /**
     * Remove the specified material.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        // Service now returns JsonResponse directly
        return $this->materialService->deleteMaterial($id);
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