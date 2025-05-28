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
        // Basic data structure
        $data = [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->factory?->factory_name,
            'shipping_type' => $this->shipping_type,
            'shipping_type_text' => ShippingType::getLabel($this->shipping_type),
            'is_express' => (bool)$this->is_express,
            'status' => $this->status,
            'status_text' => ShipmentRequestEnum::getLabel($this->status),
            'created_at' => $this->created_at->diffForHumans(),
            'updated_at' => $this->updated_at->diffForHumans(),
            'customs_document_id' => $this->customs_document_id,
            'offers_count' => $this->offers_count ?? 0,
            'accepted_offer_id' => $this->accepted_offer_id,
            'has_accepted_offer' => $this->accepted_offer_id !== null,
        ];
        
        // Add customs document
        $data['customs_document'] = $this->whenLoaded('customsDocument', function() {
            return $this->getCustomsDocument();
        });
        
        // Add factory address information
        $data['factory_address'] = $this->whenLoaded('factoryAddress', function() use ($request) {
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
            
            // Add city if loaded
            if ($this->factoryAddress->relationLoaded('city') && $this->factoryAddress->city) {
                $addressData['city'] = new CityResource($this->factoryAddress->city);
            }
            
            return $addressData;
        });
        
        // Add receiver city
        $data['receiver_city'] = $this->whenLoaded('receiverCity', function() {
            return new CityResource($this->receiverCity);
        });

        // Add detailed information for show/edit routes
        if ($this->isDetailView($request)) {
            $data['recipient'] = $this->getRecipientData();
        }
        
        // Add shipment items with weight and volume calculations
        if ($this->relationLoaded('items')) {
            $itemsData = $this->getShipmentItems();
            $data['shipments'] = $itemsData['shipments'];
            $data['shipments_count'] = $itemsData['shipments_count'];
            $data['has_images'] = $itemsData['has_images'];
            $data['total_weight'] = $this->total_weight;
            $data['total_volume'] = $this->total_volume;
            $data['total_weight_formatted'] = $this->formatted_total_weight;
            $data['total_volume_formatted'] = $this->formatted_total_volume;
        } else {
            $data['shipments'] = [];
            $data['shipments_count'] = 0;
            $data['has_images'] = false;
            $data['total_weight'] = 0;
            $data['total_volume'] = 0;
            $data['total_weight_formatted'] = '0.00 kg';
            $data['total_volume_formatted'] = '0.00 m³';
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
        if ($this->customsDocument) {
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
     * Get shipment items - Direct array without extra nesting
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