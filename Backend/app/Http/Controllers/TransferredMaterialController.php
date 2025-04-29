<?php

namespace App\Http\Controllers;

use App\Exceptions\AppException;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\MaterialRequest;
use App\Services\TransferredMaterialService;
use Illuminate\Http\Request;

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
     */
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'sort_by', 'sort_direction', 'per_page']);
        $materials = $this->materialService->getAllMaterials($filters);
        
        return ResponseHelper::success('messages.materials_fetched', [
            'materials' => $materials->items(),
            'pagination' => [
                'total' => $materials->total(),
                'per_page' => $materials->perPage(),
                'current_page' => $materials->currentPage(),
                'last_page' => $materials->lastPage(),
            ],
        ]);
    }
    
    /**
     * Store a newly created material.
     */
    public function store(MaterialRequest $request)
    {
        try {
            $material = $this->materialService->createMaterial($request->validated());
            
            return ResponseHelper::success('messages.material_created', [
                'material' => $material
            ]);
        } catch (AppException $e) {
            return ResponseHelper::error($e->getMessage());
        }
    }
    
    /**
     * Display the specified material.
     */
    public function show($id)
    {
        try {
            $material = $this->materialService->getMaterialById($id);
            
            return ResponseHelper::success('messages.material_fetched', [
                'material' => $material
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ResponseHelper::error('messages.material_not_found', null, [], 404);
        }
    }
    
    /**
     * Update the specified material.
     */
    public function update(MaterialRequest $request, $id)
    {
        try {
            $material = $this->materialService->updateMaterial($id, $request->validated());
            
            return ResponseHelper::success('messages.material_updated', [
                'material' => $material
            ]);
        } catch (AppException $e) {
            return ResponseHelper::error($e->getMessage());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ResponseHelper::error('messages.material_not_found', null, [], 404);
        }
    }
    
    /**
     * Remove the specified material.
     */
    public function destroy($id)
    {
        try {
            $this->materialService->deleteMaterial($id);
            
            return ResponseHelper::success('messages.material_deleted');
        } catch (AppException $e) {
            return ResponseHelper::error($e->getMessage());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return ResponseHelper::error('messages.material_not_found', null, [], 404);
        }
    }
    
    /**
     * Get materials for dropdown.
     */
    public function getDropdownOptions()
    {
        $materials = $this->materialService->getMaterialsForDropdown();
        
        return ResponseHelper::success('messages.materials_fetched', [
            'materials' => $materials
        ]);
    }
}