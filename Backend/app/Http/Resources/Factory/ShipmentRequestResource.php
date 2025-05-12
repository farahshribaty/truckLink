<?php

namespace App\Http\Resources\Factory;

use App\Enums\FileType;
use App\Enums\ShipmentRequestEnum;
use App\Enums\ShippingType;
use App\Models\FactoryFile;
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
        
        // Basic data for all requests (including index/getAll)
        $data = [
            'id' => $this->id,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->factory->factory_name ?? null,
            'shipping_type' => $this->shipping_type, // Integer value
            'shipping_type_text' => ShippingType::getLabel($this->shipping_type), // Text label
            'is_express' => (bool)$this->is_express,
            'status' => $this->status, // Integer value
            'status_text' => ShipmentRequestEnum::getLabel($this->status), // Text label
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at->format('Y-m-d H:i:s'),
        ];
        
        // Always include customs document id
        $data['customs_document_id'] = $this->customs_document_id;
        
        // Handle the customs document - check if relation is loaded properly first
        $customsDocumentInfo = null;
        if ($this->relationLoaded('customsDocument') && $this->customsDocument) {
            // If relation is loaded, use it directly
            $customsDocumentInfo = [
                'id' => $this->customsDocument->id,
                'url' => $this->customsDocument->file_url,
                'path' => $this->customsDocument->file_path,
                'file_type' => $this->customsDocument->file_type,
                'file_type_label' => $this->customsDocument->file_type_label,
                'file_size' => $this->customsDocument->file_size,
                'file_extension' => $this->customsDocument->file_extension,
                'uploaded_at' => $this->customsDocument->uploaded_at->format('Y-m-d H:i:s'),
            ];
        } elseif ($this->customs_document_id) {
            // If relation is not loaded but we have an ID, try to get basic info
            try {
                $file = FactoryFile::find($this->customs_document_id);
                if ($file) {
                    $customsDocumentInfo = [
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
                // In case of any error, just leave customsDocumentInfo as null
            }
        }
        
        $data['customs_document'] = $customsDocumentInfo;

        // Include factory address and city information in all responses (simplified for list views)
        if ($this->relationLoaded('factoryAddress') && $this->factoryAddress) {
            $factoryAddressData = [
                'id' => $this->factoryAddress->id,
                'city_id' => $this->factoryAddress->city_id,
            ];
            
            // Include city name if city is loaded
            if ($this->factoryAddress->relationLoaded('city') && $this->factoryAddress->city) {
                $factoryAddressData['city'] = [
                    'id' => $this->factoryAddress->city->id,
                    'name' => $lang == 'ar' ? $this->factoryAddress->city->name_ar : $this->factoryAddress->city->name_en,
                ];
            }
            
            $data['factory_address'] = $factoryAddressData;
        }
        
        // Include receiver city in all responses (simplified for list views)
        if ($this->relationLoaded('receiverCity') && $this->receiverCity) {
            $data['receiver_city'] = [
                'id' => $this->receiverCity->id,
                'name' => $lang == 'ar' ? $this->receiverCity->name_ar : $this->receiverCity->name_en,
            ];
        }

        // Check if the request is for detailed information
        // If so, include additional detailed information
        if ($request->routeIs('shipment-requests.show') || 
            $request->routeIs('shipment-requests.edit') || 
            $request->route('id') === $this->id) {
            
            // Expand factory address information with full details
            if ($this->relationLoaded('factoryAddress') && $this->factoryAddress) {
                $factoryAddressData = [
                    'id' => $this->factoryAddress->id,
                    'city_id' => $this->factoryAddress->city_id,
                    'latitude' => $this->factoryAddress->latitude,
                    'longitude' => $this->factoryAddress->longitude,
                    'address' => $this->factoryAddress->address,
                    'is_main' => (bool)$this->factoryAddress->is_main,
                ];
                
                if ($this->factoryAddress->relationLoaded('city') && $this->factoryAddress->city) {
                    $factoryAddressData['city'] = [
                        'id' => $this->factoryAddress->city->id,
                        'name' => $lang == 'ar' ? $this->factoryAddress->city->name_ar : $this->factoryAddress->city->name_en,
                    ];
                }
                
                $data['factory_address'] = $factoryAddressData;
            }
            
            // Recipient full information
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
                $recipientData['city'] = [
                    'id' => $this->receiverCity->id,
                    'name' => $lang == 'ar' ? $this->receiverCity->name_ar : $this->receiverCity->name_en,
                ];
            }
            
            $data['recipient'] = $recipientData;
        }
        
        // Handle shipment items safely
        if ($this->relationLoaded('items')) {
            // Use collection safely
            $itemsCollection = $this->items;
            
            if ($itemsCollection && $itemsCollection->isNotEmpty()) {
                try {
                    $data['shipments'] = ShipmentRequestItemResource::collection($itemsCollection);
                    $data['shipments_count'] = $itemsCollection->count();
                    $data['has_images'] = $itemsCollection->contains(function ($item) {
                        return !empty($item->product_image);
                    });
                } catch (\Exception $e) {
                    // Fallback in case of error
                    $data['shipments'] = [];
                    $data['shipments_count'] = 0;
                    $data['has_images'] = false;
                }
            } else {
                $data['shipments'] = [];
                $data['shipments_count'] = 0;
                $data['has_images'] = false;
            }
        }
        
        return $data;
    }
}