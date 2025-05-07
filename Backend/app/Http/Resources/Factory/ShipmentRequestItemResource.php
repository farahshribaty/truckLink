<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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
        // Get language from header or use default
        $lang = $request->header('Accept-Language', 'en');
        
        $data = [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'product_name' => $this->product_name,
            'category_id' => $this->transferred_materials_id,
            'description' => $this->description,
            'is_fragile' => (bool)$this->is_fragile,
        ];
        
        // Product image - always include, but with varying levels of detail
        if ($this->product_image) {
            $data['image'] = [
                'id' => $this->id, // Use the item ID as the image ID since it's a one-to-one relationship
                'url' => Storage::url($this->product_image),
                'path' => $this->product_image,
                'extension' => pathinfo($this->product_image, PATHINFO_EXTENSION),
            ];
            
            // Include file size only in detailed views to save performance in list views
            if ($request->routeIs('shipment-requests.show') || 
                $request->routeIs('shipment-requests.edit') || 
                $request->route('id') == $this->shipment_request_id) {
                $data['image']['file_size'] = $this->getReadableFileSize($this->product_image);
            }
        } else {
            $data['image'] = null;
        }
        
        // Include category information if available
        $category = $this->whenLoaded('category');
        if ($category) {
            $data['category'] = [
                'id' => $category->id,
                'name' => $lang == 'ar' ? $category->name_ar : $category->name_en,
            ];
        }
        
        return $data;
    }
    
    /**
     * Get readable file size for an image.
     *
     * @param string $path
     * @return string|null
     */
    private function getReadableFileSize($path): ?string
    {
        if (Storage::exists($path)) {
            $bytes = Storage::size($path);
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            
            for ($i = 0; $bytes > 1024; $i++) {
                $bytes /= 1024;
            }
            
            return round($bytes, 2) . ' ' . $units[$i];
        }
        
        return null;
    }
}