<?php

namespace App\Services;

use App\Helpers\ResponseHelper;
use App\Models\TransferredMaterial;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;

class TransferredMaterialService
{
    /**
     * Get all materials.
     *
     * @param array $filters
     * @return JsonResponse
     */
    public function getAllMaterials(array $filters = []): JsonResponse
    {
        try {
            $query = TransferredMaterial::query();
        
            if (!empty($filters['search'])) {
                $query->where('name', 'like', '%' . $filters['search'] . '%');
            }
        
            $sortBy = $filters['sort_by'] ?? 'id';
            $sortDirection = $filters['sort_direction'] ?? 'asc';
            $query->orderBy($sortBy, $sortDirection);
        
            $perPage = $filters['per_page'] ?? 10;
            $materials = $query->paginate($perPage);
            
            // Ensure the collection includes IDs
            foreach ($materials as $material) {
                $material->makeVisible(['id']);
            }
            
            return ResponseHelper::success(
                'messages.materials_fetched',
                $materials
            );
        } catch (\Exception $e) {
            Log::error("Error fetching materials: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.materials_fetch_failed',
                null,
                ['error_type' => 'materials_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get material by ID.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function getMaterialById(int $id): JsonResponse
    {
        try {
            $material = TransferredMaterial::findOrFail($id);
            
            // Make sure ID is visible
            $material->makeVisible(['id']);
            
            return ResponseHelper::success(
                'messages.material_fetched',
                $material
            );
        } catch (ModelNotFoundException $e) {
            return ResponseHelper::error(
                'messages.material_not_found',
                null,
                ['error_type' => 'material_not_found'],
                404
            );
        } catch (\Exception $e) {
            Log::error("Error fetching material: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.material_fetch_failed',
                null,
                ['error_type' => 'material_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Create a new material.
     *
     * @param array $data
     * @return JsonResponse
     */
    public function createMaterial(array $data): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Check if material with same name already exists
            if (TransferredMaterial::where('name', $data['name'])->exists()) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.material_already_exists',
                    null,
                    ['error_type' => 'material_already_exists']
                );
            }
            
            // Create new material
            $material = TransferredMaterial::create([
                'name' => $data['name']
            ]);
            
            DB::commit();
            
            Log::info("Material created: {$material->id} - {$material->name}");
            
            // Make sure ID is visible
            $material->makeVisible(['id']);
            
            return ResponseHelper::success(
                'messages.material_created',
                $material
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating material: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.material_creation_failed',
                null,
                ['error_type' => 'material_creation_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Update an existing material.
     *
     * @param int $id
     * @param array $data
     * @return JsonResponse
     */
    public function updateMaterial(int $id, array $data): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find the material
            $material = TransferredMaterial::findOrFail($id);
            
            // Check if new name conflicts with existing material
            if (isset($data['name']) && $data['name'] !== $material->name) {
                if (TransferredMaterial::where('name', $data['name'])->where('id', '!=', $id)->exists()) {
                    DB::rollBack();
                    return ResponseHelper::error(
                        'messages.material_already_exists',
                        null,
                        ['error_type' => 'material_already_exists']
                    );
                }
            }
            
            // Update material
            $material->update([
                'name' => $data['name'] ?? $material->name
            ]);
            
            DB::commit();
            
            Log::info("Material updated: {$material->id} - {$material->name}");
            
            // Make sure ID is visible
            $material->makeVisible(['id']);
            
            return ResponseHelper::success(
                'messages.material_updated',
                $material->fresh()
            );
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            
            return ResponseHelper::error(
                'messages.material_not_found',
                null,
                ['error_type' => 'material_not_found'],
                404
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error updating material: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.material_update_failed',
                null,
                ['error_type' => 'material_update_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Delete a material.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function deleteMaterial(int $id): JsonResponse
    {
        try {
            DB::beginTransaction();
            
            // Find the material
            $material = TransferredMaterial::findOrFail($id);
            
            // Check if the material is being used by any shipment
            // Use a more reliable method to check relationships
            $relatedItems = DB::table('shipment_request_items')
                ->where('transferred_materials_id', $id)
                ->exists();
                
            if ($relatedItems) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.material_in_use',
                    null,
                    ['error_type' => 'material_in_use']
                );
            }
            
            // Delete material
            $material->delete();
            
            DB::commit();
            
            Log::info("Material deleted: {$id}");
            
            return ResponseHelper::success('messages.material_deleted');
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            
            return ResponseHelper::error(
                'messages.material_not_found',
                null,
                ['error_type' => 'material_not_found'],
                404
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting material: " . $e->getMessage(), [
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.material_deletion_failed',
                null,
                ['error_type' => 'material_deletion_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get materials for dropdown (without pagination).
     *
     * @return JsonResponse
     */
    public function getMaterialsForDropdown(): JsonResponse
    {
        try {
            $materials = TransferredMaterial::select('id', 'name')
                ->orderBy('name')
                ->get();
                
            // Ensure IDs are visible
            foreach ($materials as $material) {
                $material->makeVisible(['id']);
            }
            
            return ResponseHelper::success(
                'messages.materials_fetched',
                $materials
            );
        } catch (\Exception $e) {
            Log::error("Error fetching materials for dropdown: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.materials_fetch_failed',
                null,
                ['error_type' => 'materials_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
}