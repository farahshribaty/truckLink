<?php

namespace App\Services;

use App\Exceptions\AppException;
use App\Models\TransferredMaterial;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransferredMaterialService
{
    /**
     * Get all materials.
     *
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getAllMaterials(array $filters = [])
    {
        try {
            $query = TransferredMaterial::query();
            
            // Apply search filter if provided
            if (isset($filters['search']) && !empty($filters['search'])) {
                $query->where('name', 'like', '%' . $filters['search'] . '%');
            }
            
            // Apply sorting
            $sortBy = $filters['sort_by'] ?? 'id';
            $sortDirection = $filters['sort_direction'] ?? 'asc';
            $query->orderBy($sortBy, $sortDirection);
            
            return $query->paginate($filters['per_page'] ?? 15);
        } catch (\Exception $e) {
            Log::error("Error fetching materials: " . $e->getMessage());
            throw new AppException(__('messages.materials_fetch_failed'), null, $e);
        }
    }
    
    /**
     * Get material by ID.
     *
     * @param int $id
     * @return TransferredMaterial
     * @throws AppException
     */
    public function getMaterialById(int $id): TransferredMaterial
    {
        try {
            return TransferredMaterial::findOrFail($id);
        } catch (ModelNotFoundException $e) {
            throw new AppException(__('messages.material_not_found'), null, $e, 404);
        } catch (\Exception $e) {
            Log::error("Error fetching material: " . $e->getMessage());
            throw new AppException(__('messages.material_fetch_failed'), null, $e);
        }
    }
    
    /**
     * Create a new material.
     *
     * @param array $data
     * @return TransferredMaterial
     * @throws AppException
     */
    public function createMaterial(array $data): TransferredMaterial
    {
        try {
            DB::beginTransaction();
            
            // Check if material with same name already exists
            if (TransferredMaterial::where('name', $data['name'])->exists()) {
                throw new AppException(__('messages.material_already_exists'));
            }
            
            // Create new material
            $material = TransferredMaterial::create([
                'name' => $data['name']
            ]);
            
            DB::commit();
            
            Log::info("Material created: {$material->id} - {$material->name}");
            
            return $material;
        } catch (AppException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating material: " . $e->getMessage());
            throw new AppException(__('messages.material_creation_failed'), null, $e);
        }
    }
    
    /**
     * Update an existing material.
     *
     * @param int $id
     * @param array $data
     * @return TransferredMaterial
     * @throws AppException
     */
    public function updateMaterial(int $id, array $data): TransferredMaterial
    {
        try {
            DB::beginTransaction();
            
            // Find the material
            $material = TransferredMaterial::findOrFail($id);
            
            // Check if new name conflicts with existing material
            if (isset($data['name']) && $data['name'] !== $material->name) {
                if (TransferredMaterial::where('name', $data['name'])->where('id', '!=', $id)->exists()) {
                    throw new AppException(__('messages.material_already_exists'));
                }
            }
            
            // Update material
            $material->update([
                'name' => $data['name'] ?? $material->name
            ]);
            
            DB::commit();
            
            Log::info("Material updated: {$material->id} - {$material->name}");
            
            return $material->fresh();
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new AppException(__('messages.material_not_found'), null, $e, 404);
        } catch (AppException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error updating material: " . $e->getMessage());
            throw new AppException(__('messages.material_update_failed'), null, $e);
        }
    }
    
    /**
     * Delete a material.
     *
     * @param int $id
     * @return bool
     * @throws AppException
     */
    public function deleteMaterial(int $id): bool
    {
        try {
            DB::beginTransaction();
            
            // Find the material
            $material = TransferredMaterial::findOrFail($id);
            
            // Check if the material is being used by any shipment
            if ($material->shipmentItems()->exists()) {
                throw new AppException(__('messages.material_in_use'));
            }
            
            // Delete material
            $material->delete();
            
            DB::commit();
            
            Log::info("Material deleted: {$id}");
            
            return true;
        } catch (ModelNotFoundException $e) {
            DB::rollBack();
            throw new AppException(__('messages.material_not_found'), null, $e, 404);
        } catch (AppException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting material: " . $e->getMessage());
            throw new AppException(__('messages.material_deletion_failed'), null, $e);
        }
    }
    
    /**
     * Get materials for dropdown (without pagination).
     *
     * @return \Illuminate\Support\Collection
     * @throws AppException
     */
    public function getMaterialsForDropdown()
    {
        try {
            return TransferredMaterial::select('id', 'name')
                ->orderBy('name')
                ->get();
        } catch (\Exception $e) {
            Log::error("Error fetching materials for dropdown: " . $e->getMessage());
            throw new AppException(__('messages.materials_fetch_failed'), null, $e);
        }
    }
}