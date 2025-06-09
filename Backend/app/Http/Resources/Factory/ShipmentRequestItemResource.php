<?php

namespace App\Http\Resources\Factory;

use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\ShippingCompany\MaterialResource;

class ShipmentRequestItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'product_name' => $this->product_name,
            'category_id' => $this->transferred_materials_id,
            'description' => $this->description,
            'is_fragile' => (bool) $this->is_fragile,
            'weight' => $this->weight,
            'volume' => $this->volume,
            'weight_formatted' => $this->formatted_weight,
            'volume_formatted' => $this->formatted_volume,
            'image' => $this->getImageData(),
            'category' => $this->getCategoryData(),
        ];
    }

    protected function getImageData(): ?array
    {
        if (!$this->product_image) {
            return null;
        }

        $imageData = [
            'id' => $this->id,
        ];
        return $imageData;
    }

    protected function getCategoryData()
    {
        if ($this->relationLoaded('category') && $this->category) {
            return new MaterialResource($this->category);
        }
        if ($this->transferred_materials_id) {
            return [
                'id' => $this->transferred_materials_id,
                'name' => $this->category->name ?? null,
            ];
        }
        
        return null;
    }
}