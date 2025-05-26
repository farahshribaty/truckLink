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
            'url' => Storage::url($this->product_image),
            'path' => $this->product_image,
            'extension' => pathinfo($this->product_image, PATHINFO_EXTENSION),
            'file_size' => $this->getProductImageSize(),
        ];

        $imageData['view_url'] = $this->getRouteSafe('factory.product-images.view');
        $imageData['download_url'] = $this->getRouteSafe('factory.product-images.download');

        return $imageData;
    }

    protected function getRouteSafe(string $route): ?string
    {
        try {
            return route($route, ['itemId' => $this->id]);
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function getCategoryData()
    {
        // إذا كانت العلاقة محملة، أرجع المورد مباشرة
        if ($this->relationLoaded('category') && $this->category) {
            return new MaterialResource($this->category);
        }
        
        // إذا لم تكن محملة ولكن لدينا ID، أرجع البيانات الأساسية
        if ($this->transferred_materials_id) {
            return [
                'id' => $this->transferred_materials_id,
                'name' => null, // سيتم تحميلها لاحقاً إذا لزم الأمر
            ];
        }
        
        return null;
    }

    protected function getProductImageSize(): ?string
    {
        if (!Storage::exists($this->product_image)) {
            return null;
        }

        try {
            $bytes = Storage::size($this->product_image);
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = 0;

            while ($bytes > 1024 && $i < count($units) - 1) {
                $bytes /= 1024;
                $i++;
            }

            return round($bytes, 2) . ' ' . $units[$i];
        } catch (\Exception $e) {
            return null;
        }
    }
}