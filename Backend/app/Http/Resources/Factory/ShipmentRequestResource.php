<?php

namespace App\Http\Resources\Factory;

use App\Enums\FileType;
use App\Enums\ShipmentRequestEnum;
use App\Enums\ShippingType;
use App\Models\FactoryFile;
use App\Http\Resources\Admin\CityResource;
use Illuminate\Http\Resources\Json\JsonResource;

class ShipmentRequestResource extends JsonResource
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
        
        // Basic data structure
        $data = [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->factory_name ?? null,
            'shipping_type' => $this->shipping_type,
            'shipping_type_text' => ShippingType::getLabel($this->shipping_type),
            'is_express' => (bool)$this->is_express,
            'status' => $this->status,
            'status_text' => ShipmentRequestEnum::getLabel($this->status),
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
            'customs_document_id' => $this->customs_document_id,
            'customs_document' => $this->getCustomsDocument(),
        ];
        
        // Add factory address information
        if ($this->relationLoaded('factoryAddress') && $this->factoryAddress) {
            $data['factory_address'] = $this->getFactoryAddress($request);
            
            // Add city resource if loaded
            if ($this->factoryAddress->relationLoaded('city') && $this->factoryAddress->city) {
                $data['factory_address']['city'] = new CityResource($this->factoryAddress->city);
            }
        }
        
        // Add receiver city
        if ($this->relationLoaded('receiverCity') && $this->receiverCity) {
            $data['receiver_city'] = new CityResource($this->receiverCity);
        }

        // Add detailed information for show/edit routes
        if ($this->isDetailView($request)) {
            $data['recipient'] = $this->getRecipientData();
        }
        
        // Add shipment items
        if ($this->relationLoaded('items')) {
            $itemsInfo = $this->getShipmentItems();
            $data = array_merge($data, $itemsInfo);
        }
        
        return $data;
    }
    
    /**
     * Check if this is a detailed view request
     */
    protected function isDetailView($request): bool
    {
        return $request->routeIs('shipment-requests.show') || 
               $request->routeIs('shipment-requests.edit') || 
               $request->route('id') === $this->id;
    }
    
    /**
     * Get customs document information
     */
    protected function getCustomsDocument(): ?array
    {
        // Check if relation is loaded
        if ($this->relationLoaded('customsDocument') && $this->customsDocument) {
            return [
                'id' => $this->customsDocument->id,
                'url' => $this->customsDocument->file_url,
                'path' => $this->customsDocument->file_path,
                'file_type' => $this->customsDocument->file_type,
                'file_type_label' => $this->customsDocument->file_type_label,
                'file_size' => $this->customsDocument->file_size,
                'file_extension' => $this->customsDocument->file_extension,
                'uploaded_at' => $this->customsDocument->uploaded_at->format('Y-m-d H:i:s'),
            ];
        } 
        
        // Try to get info if we just have ID
        if ($this->customs_document_id) {
            try {
                $file = FactoryFile::find($this->customs_document_id);
                if ($file) {
                    return [
                        'id' => $file->id,
                        'url' => $file->file_url,
                        'path' => $file->file_path,
                        'file_type' => $file->file_type,
                        'file_type_label' => $file->file_type_label,
                        'file_size' => $file->file_size,
                        'file_extension' => $file->file_extension,
                        'uploaded_at' => $file->uploaded_at->format('Y-m-d H:i:s'),
                    ];
                }
            } catch (\Exception $e) {
                // Return null on any error
            }
        }
        
        return null;
    }
    
    /**
     * Get factory address data
     */
    protected function getFactoryAddress($request): array
    {
        // Simple data for list views
        $addressData = [
            'id' => $this->factoryAddress->id,
            'city_id' => $this->factoryAddress->city_id,
        ];
        
        // Add detailed data for detailed views
        if ($this->isDetailView($request)) {
            $addressData = array_merge($addressData, [
                'latitude' => $this->factoryAddress->latitude,
                'longitude' => $this->factoryAddress->longitude,
                'address' => $this->factoryAddress->address,
                'is_main' => (bool)$this->factoryAddress->is_main,
            ]);
        }
        
        return $addressData;
    }
    
    /**
     * Get recipient data
     */
    protected function getRecipientData(): array
    {
        $recipientData = [
            'name' => $this->receiver_name,
            'phone' => $this->receiver_phone,
            'national_id' => $this->receiver_national_id,
            'city_id' => $this->receiver_city_id,
            'address' => $this->receiver_address,
            'latitude' => $this->receiver_latitude,
            'longitude' => $this->receiver_longitude,
        ];
        
        if ($this->relationLoaded('receiverCity') && $this->receiverCity) {
            $recipientData['city'] = new CityResource($this->receiverCity);
        }
        
        return $recipientData;
    }
    
    /**
     * Get shipment items
     */
    protected function getShipmentItems(): array
    {
        $itemsCollection = $this->items;
        
        if ($itemsCollection && $itemsCollection->isNotEmpty()) {
            try {
                return [
                    'shipments' => ShipmentRequestItemResource::collection($itemsCollection),
                    'shipments_count' => $itemsCollection->count(),
                    'has_images' => $itemsCollection->contains(function ($item) {
                        return !empty($item->product_image);
                    }),
                ];
            } catch (\Exception $e) {
                // Fallback in case of error
            }
        }
        
        return [
            'shipments' => [],
            'shipments_count' => 0,
            'has_images' => false,
        ];
    }
}