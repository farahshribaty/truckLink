<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use App\Http\Requests\Admin\MaterialRequest;
use App\Services\TransferredMaterialService;
use App\Http\Resources\ShippingCompany\MaterialResource;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class TransferredMaterialController extends Controller
{
    public function __construct(protected TransferredMaterialService $service){}

    public function index(Request $request)
    {
        try {
            $filters = $request->only(['search', 'sort_by', 'sort_direction', 'per_page']);
            $materials = $this->service->getAllMaterials($filters)->paginate($request->perPage ?? 10);

            return ResponseHelper::success('messages.materials_fetched', MaterialResource::collection($materials)->resource);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.materials_fetch_failed', errors: $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $material = $this->service->getMaterialById($id);

            return ResponseHelper::success('messages.material_fetched', new MaterialResource($material));
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('messages.material_not_found', errors: $e->getMessage(), statusCode: 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.material_fetch_failed', errors: $e->getMessage());
        }
    }

    public function store(MaterialRequest $request)
    {
        try {
            $material = $this->service->createMaterial($request->validated());

            return ResponseHelper::success('messages.material_created', new MaterialResource($material));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.material_creation_failed', errors: $e->getMessage());
        }
    }

    public function update(MaterialRequest $request, $id)
    {
        try {
            $material = $this->service->updateMaterial($id, $request->validated());

            return ResponseHelper::success('messages.material_updated', new MaterialResource($material));
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('messages.material_not_found', errors: $e->getMessage(), statusCode: 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.material_update_failed', errors: $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $this->service->deleteMaterial($id);

            return ResponseHelper::success('messages.material_deleted');
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error('messages.material_not_found', errors: $e->getMessage(), statusCode: 404);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.material_deletion_failed', errors: $e->getMessage());
        }
    }

    public function getDropdownOptions()
    {
        try {
            $materials = $this->service->getMaterialsForDropdown();

            return ResponseHelper::success('messages.materials_fetched', MaterialResource::collection($materials));
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.materials_fetch_failed', errors: $e->getMessage());
        }
    }
}
