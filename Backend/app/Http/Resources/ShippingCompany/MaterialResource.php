<?php

namespace App\Http\Resources\ShippingCompany;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MaterialResource extends JsonResource
{
   
    public function toArray(Request $request): array
    {
        $route = $request->route();
        $isShow = $route && str_contains($route->getName() ?? '', 'show');
        $isAdminRequest = $request->is('admin/materials') || str_contains($request->path(), 'admin/materials');
        
        if ($isShow && $isAdminRequest) {
            return [
                'id' => $this->id,
                'name_en' => $this->name_en,
                'name_ar' => $this->name_ar,
            ];
        }
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
