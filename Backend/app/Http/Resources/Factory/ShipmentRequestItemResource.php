<?php

namespace App\Http\Resources\Factory;

use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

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
        $data = [
            'id' => $this->id,
            'shipment_request_id' => $this->shipment_request_id,
            'product_name' => $this->product_name,
            'category_id' => $this->transferred_materials_id,
            'description' => $this->description,
            'is_fragile' => (bool)$this->is_fragile,
        ];
        
        // Add image information if exists
        if ($this->product_image) {
            $imageData = [
                'id' => $this->id, // Same as item ID since we don't have a separate image entity
                'url' => Storage::url($this->product_image),
                'path' => $this->product_image,
                'extension' => pathinfo($this->product_image, PATHINFO_EXTENSION),
                'file_size' => $this->getProductImageSize(),
            ];
            
            // Only add URLs if the routes exist (avoids errors if route names change)
            try {
                if (route('factory.product-images.view', ['itemId' => $this->id], false)) {
                    $imageData['view_url'] = route('factory.product-images.view', ['itemId' => $this->id]);
                }
                
                if (route('factory.product-images.download', ['itemId' => $this->id], false)) {
                    $imageData['download_url'] = route('factory.product-images.download', ['itemId' => $this->id]);
                }
            } catch (\Exception $e) {
                // Routes don't exist, just continue without adding them
            }
            
            $data['image'] = $imageData;
        } else {
            $data['image'] = null;
        }
        
        // Include category information if loaded - use safe approach
        if ($this->relationLoaded('category') && $this->category) {
            $data['category'] = [
                'id' => $this->category->id,
                'name' => $this->category->name ?? null
            ];
        } else {
            // Always include at least basic category info
            $data['category'] = [
                'id' => $this->transferred_materials_id,
                'name' => null
            ];
        }
        
        return $data;
    }
    
    /**
     * Get product image size in a human-readable format.
     *
     * @return string|null
     */
    protected function getProductImageSize()
    {
        if ($this->product_image && Storage::exists($this->product_image)) {
            try {
                $bytes = Storage::size($this->product_image);
                $units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
                
                for ($i = 0; $bytes > 1024; $i++) {
                    $bytes /= 1024;
                }
                
                return round($bytes, 2) . ' ' . $units[$i];
            } catch (\Exception $e) {
                return null;
            }
        }
        
        return null;
    }
}