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
        // Support search by name_en or name_ar
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function($q) use ($search) {
                $q->where('name_en', 'like', "%$search%")
                  ->orWhere('name_ar', 'like', "%$search%") ;
            });
        }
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
            if (TransferredMaterial::where('name_en', $data['name_en'])->orWhere('name_ar', $data['name_ar'])->exists()) {
                throw new \Exception('Material already exists');
            }
            $material = TransferredMaterial::create([
                'name_en' => $data['name_en'],
                'name_ar' => $data['name_ar'],
            ]);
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
            if ((isset($data['name_en']) && $data['name_en'] !== $material->name_en) || (isset($data['name_ar']) && $data['name_ar'] !== $material->name_ar)) {
                if (TransferredMaterial::where(function($q) use ($data, $id) {
                    if (isset($data['name_en'])) $q->where('name_en', $data['name_en']);
                    if (isset($data['name_ar'])) $q->orWhere('name_ar', $data['name_ar']);
                })->where('id', '!=', $id)->exists()) {
                    throw new \Exception('Material already exists');
                }
            }
            $material->update([
                'name_en' => $data['name_en'] ?? $material->name_en,
                'name_ar' => $data['name_ar'] ?? $material->name_ar,
            ]);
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
        return TransferredMaterial::select('id', 'name_en', 'name_ar')->orderBy('name_en')->get();
    }
}
