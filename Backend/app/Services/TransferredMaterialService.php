<?php

namespace App\Services;

use App\Filters\TransferredMaterialFilter;
use App\Models\TransferredMaterial;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TransferredMaterialService
{

    public function getAllMaterials(array $filters = [])
    {
        $query = TransferredMaterial::query();
        $query = (new TransferredMaterialFilter(request()))->apply($query);
        
        return $query;
    }
    

    public function getMaterialById(int $id): TransferredMaterial
    {
        return TransferredMaterial::findOrFail($id);
    }

    public function createMaterial(array $data): TransferredMaterial
    {
        DB::beginTransaction();

        try {
            if (TransferredMaterial::where('name', $data['name'])->exists()) {
                throw new \Exception('Material already exists');
            }

            $material = TransferredMaterial::create(['name' => $data['name']]);

            DB::commit();
            return $material;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating material: " . $e->getMessage());
            throw $e;
        }
    }

    public function updateMaterial(int $id, array $data): TransferredMaterial
    {
        DB::beginTransaction();

        try {
            $material = TransferredMaterial::findOrFail($id);

            if (isset($data['name']) && $data['name'] !== $material->name) {
                if (TransferredMaterial::where('name', $data['name'])->where('id', '!=', $id)->exists()) {
                    throw new \Exception('Material already exists');
                }
            }

            $material->update(['name' => $data['name'] ?? $material->name]);

            DB::commit();
            return $material->fresh();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error updating material: " . $e->getMessage());
            throw $e;
        }
    }

    public function deleteMaterial(int $id): void
    {
        DB::beginTransaction();

        try {
            $material = TransferredMaterial::findOrFail($id);

            $relatedItems = DB::table('shipment_request_items')
                ->where('transferred_materials_id', $id)
                ->exists();

            if ($relatedItems) {
                throw new \Exception('Material is in use');
            }

            $material->delete();
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting material: " . $e->getMessage());
            throw $e;
        }
    }

    public function getMaterialsForDropdown()
    {
        return TransferredMaterial::select('id', 'name')->orderBy('name')->get();
    }
}
