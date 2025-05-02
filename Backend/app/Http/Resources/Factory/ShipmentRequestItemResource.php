<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Resources\Json\JsonResource;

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
            'category_id' => $this->transferred_materials_id,
            'category_name' => $this->material->name ?? null,
            'product_name' => $this->product_name,
            'description' => $this->description,
            'is_fragile' => $this->is_fragile,
            'product_image' => $this->product_image ? url('storage/' . $this->product_image) : null,
         
        ];
    }
}