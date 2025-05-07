<?php

namespace App\Http\Resources\Factory;

use App\Enums\FileType;
use App\Enums\RequestStatus;
use App\Enums\ShippingType;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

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
        
        // Basic data for all requests (including index/getAll)
        $data = [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->factory->factory_name ?? null,
            'shipping_type' => $this->shipping_type, // Integer value
            'shipping_type_text' => ShippingType::getLabel($this->shipping_type), // Text label
            'is_express' => (bool)$this->is_express,
            'status' => $this->status, // Integer value
            'status_text' => RequestStatus::getLabel($this->status), // Text label
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
        
        // Always include customs document basic info (even in list views)
        if ($this->customs_document) {
            $data['customs_document'] = [
                'id' => $this->id, 
                'url' => Storage::url($this->customs_document),
                'path' => $this->customs_document,
                'type' => FileType::Customs_Declaration->value,
                'type_label' => FileType::Customs_Declaration->label(),
            ];
        } else {
            $data['customs_document'] = null;
        }

        // Include factory address and city information in all responses (simplified for list views)
        $factoryAddress = $this->whenLoaded('factoryAddress');
        if ($factoryAddress) {
            $data['factory_address'] = [
                'id' => $factoryAddress->id,
                'city_id' => $factoryAddress->city_id,
            ];
            
            // Include city name if city is loaded
            if ($factoryAddress->city) {
                $data['factory_address']['city'] = [
                    'id' => $factoryAddress->city->id,
                    'name' => $lang == 'ar' ? $factoryAddress->city->name_ar : $factoryAddress->city->name_en,
                ];
            }
        }
        
        // Include receiver city in all responses (simplified for list views)
        $receiverCity = $this->whenLoaded('receiverCity');
        if ($receiverCity) {
            $data['receiver_city'] = [
                'id' => $receiverCity->id,
                'name' => $lang == 'ar' ? $receiverCity->name_ar : $receiverCity->name_en,
            ];
        }

        // Check if the request is for detailed information
        // If so, include additional detailed information
        if ($request->routeIs('shipment-requests.show') || 
            $request->routeIs('shipment-requests.edit') || 
            $request->route('id') === $this->id) {
            
            // Expand factory address information with full details
            if ($factoryAddress) {
                $data['factory_address'] = [
                    'id' => $factoryAddress->id,
                    'city_id' => $factoryAddress->city_id,
                    'city' => $factoryAddress->city ? [
                        'id' => $factoryAddress->city->id,
                        'name' => $lang == 'ar' ? $factoryAddress->city->name_ar : $factoryAddress->city->name_en,
                    ] : null,
                    'latitude' => $factoryAddress->latitude,
                    'longitude' => $factoryAddress->longitude,
                    'address' => $factoryAddress->address,
                    'is_main' => (bool)$factoryAddress->is_main,
                ];
            }
            
            // Recipient full information
            $data['recipient'] = [
                'name' => $this->receiver_name,
                'phone' => $this->receiver_phone,
                'national_id' => $this->receiver_national_id,
                'city_id' => $this->receiver_city_id,
                'city' => $this->receiverCity ? [
                    'id' => $this->receiverCity->id,
                    'name' => $lang == 'ar' ? $this->receiverCity->name_ar : $this->receiverCity->name_en,
                ] : null,
                'latitude' => $this->receiver_latitude,
                'longitude' => $this->receiver_longitude,
            ];
        }
        
        // Always include shipment items with their images (simplified for list views if not loaded)
        $items = $this->whenLoaded('items');
        if ($items && $items->isNotEmpty()) {
            $data['shipments'] = ShipmentRequestItemResource::collection($items);
            
            // For list views, include a count of items and a summary of any items with images
            $data['shipments_count'] = $items->count();
            $data['has_images'] = $items->contains(function ($item) {
                return !empty($item->product_image);
            });
        }
        
        return $data;
    }
}