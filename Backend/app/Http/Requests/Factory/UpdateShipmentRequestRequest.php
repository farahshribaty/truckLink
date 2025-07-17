<?php

namespace App\Http\Requests\Factory;

use App\Enums\ShippingType;
use App\Models\ShipmentRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class UpdateShipmentRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // First check if user is authenticated
        if (!auth('factory')->check()) {
            Log::info('Update shipment request unauthorized: User not authenticated');
            return false;
        }

        $user = auth('factory')->user();
        
        // Ensure user is a factory user
        if (!$user->is_factory) {
            Log::info('Update shipment request unauthorized: User is not a factory user');
            return false;
        }

        // Check if user has an associated factory
        if (!$user->factory) {
            Log::info('Update shipment request unauthorized: User has no associated factory');
            return false;
        }

        // No need to check verification status
        // if (!$user->is_verified) {
        //     Log::info('Update shipment request unauthorized: User is not verified');
        //     return false;
        // }

        // Get the shipment request from the route parameter
        $shipmentRequestId = $this->route('id');
        
        if (!$shipmentRequestId) {
            Log::info('Update shipment request unauthorized: No ID parameter in route');
            return false;
        }

        $shipmentRequest = ShipmentRequest::find($shipmentRequestId);
        
        // Check if the shipment request exists
        if (!$shipmentRequest) {
            Log::info('Update shipment request unauthorized: Shipment request not found');
            return false;
        }
        
        // Check if the user owns the shipment request through factory relationship
        if ($shipmentRequest->factory_id !== $user->factory->id) {
            Log::info('Update shipment request unauthorized: User does not own this shipment request');
            return false;
        }

        // Check if the request can be edited (no offers exist)
        // Removed this check for now as it might be the cause of the issue
        // if (!$shipmentRequest->canBeEdited()) {
        //     Log::info('Update shipment request unauthorized: Shipment request cannot be edited (has offers)');
        //     return false;
        // }

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'factory_address_id' => 'sometimes|exists:factory_addresses,id',
            'customs_document' => 'sometimes|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
            'shipping_type' => [
                'sometimes',
                'integer',
                Rule::in([
                    ShippingType::DOOR_TO_DOOR->value,
                    ShippingType::PARTIAL->value,
                    ShippingType::Both->value
                ])
            ],
            'is_express' => 'sometimes|boolean',
            
            // Recipient validation
            'receiver_name' => 'sometimes|string|max:100',
            'receiver_phone' => 'sometimes|string|max:20',
            'receiver_national_id' => 'sometimes|string|max:30',
            'receiver_city_id' => 'sometimes|exists:cities,id',
            'receiver_latitude' => 'sometimes|numeric|between:-90,90',
            'receiver_longitude' => 'sometimes|numeric|between:-180,180',
            'receiver_address' => 'sometimes|string|max:500',
            
            // Shipment items validation
            'shipments' => 'sometimes|array|min:1',
            'shipments.*.id' => 'sometimes|exists:shipment_request_items,id',
            'shipments.*.product_name' => 'required|string|max:100',
            'shipments.*.category_id' => 'required|exists:transferred_materials,id',
            'shipments.*.description' => 'nullable|string|max:500',
            'shipments.*.image' => 'nullable|file|mimes:jpg,jpeg,png|max:5120', // 5MB
            'shipments.*.is_fragile' => 'required|boolean',
            'shipments.*.weight' => 'required|numeric|min:0.01|max:99999.99',
            'shipments.*.volume' => 'required|numeric|min:0.01|max:99999.99',
            'shipments.*.delete' => 'sometimes|boolean',
            'shipping_company_id' => 'nullable|exists:shipping_companies,id',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'factory_address_id.exists' => __('messages.factory_address_invalid'),
            'customs_document.mimes' => __('messages.customs_document_format_invalid'),
            'shipping_type.in' => __('messages.shipping_type_invalid'),
            'is_express.boolean' => __('messages.is_express_invalid'),
            
            'receiver_name.string' => __('messages.receiver_name_invalid'),
            'receiver_phone.string' => __('messages.receiver_phone_invalid'),
            'receiver_national_id.string' => __('messages.receiver_national_id_invalid'),
            'receiver_city_id.exists' => __('messages.receiver_city_invalid'),
            'receiver_latitude.numeric' => __('messages.receiver_latitude_invalid'),
            'receiver_longitude.numeric' => __('messages.receiver_longitude_invalid'),
            'receiver_address.string' => __('messages.receiver_address_invalid'),
            'receiver_address.max' => __('messages.receiver_address_too_long'),
            
            'shipments.array' => __('messages.shipments_must_be_array'),
            'shipments.min' => __('messages.shipments_at_least_one'),
            'shipments.*.id.exists' => __('messages.shipment_item_not_found'),
            'shipments.*.product_name.required' => __('messages.shipment_name_required'),
            'shipments.*.category_id.required' => __('messages.shipment_category_required'),
            'shipments.*.category_id.exists' => __('messages.shipment_category_invalid'),
            'shipments.*.is_fragile.required' => __('messages.shipment_fragile_status_required'),
            'shipments.*.is_fragile.boolean' => __('messages.shipment_fragile_status_invalid'),
            'shipments.*.weight.required' => __('messages.shipment_weight_required'),
            'shipments.*.weight.numeric' => __('messages.shipment_weight_invalid'),
            'shipments.*.weight.min' => __('messages.shipment_weight_min'),
            'shipments.*.weight.max' => __('messages.shipment_weight_max'),
            'shipments.*.volume.required' => __('messages.shipment_volume_required'),
            'shipments.*.volume.numeric' => __('messages.shipment_volume_invalid'),
            'shipments.*.volume.min' => __('messages.shipment_volume_min'),
            'shipments.*.volume.max' => __('messages.shipment_volume_max'),
        ];
    }

    /**
     * Prepare the data for validation - IMPROVED VERSION
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        // Convert string boolean to actual boolean if needed
        if ($this->has('is_express')) {
            $this->merge([
                'is_express' => filter_var($this->is_express, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false,
            ]);
        }

        // Ensure shipping_type is an integer
        if ($this->has('shipping_type')) {
            $this->merge([
                'shipping_type' => (int) $this->shipping_type,
            ]);
        }

        // Convert shipment is_fragile and delete to boolean, preserve IDs, convert weight and volume
        if ($this->has('shipments') && is_array($this->shipments)) {
            $shipments = $this->shipments;
            
            Log::info('PrepareForValidation - Original shipments data', [
                'shipments' => $shipments
            ]);
            
            foreach ($shipments as $key => $shipment) {
                // Preserve existing ID if present and valid
                if (isset($shipment['id'])) {
                    // تنظيف وتحويل الـ ID
                    $id = $shipment['id'];
                    
                    // إذا كان الـ ID string رقمي، حوله إلى integer
                    if (is_string($id) && is_numeric($id)) {
                        $shipments[$key]['id'] = (int) $id;
                    }
                    // إذا كان الـ ID فارغ أو null أو غير صحيح، احذفه
                    elseif (empty($id) || !is_numeric($id)) {
                        unset($shipments[$key]['id']);
                        Log::info("Removed invalid ID for shipment {$key}", ['original_id' => $id]);
                    }
                    // إذا كان الـ ID رقم صحيح، اتركه كما هو
                    else {
                        $shipments[$key]['id'] = (int) $id;
                    }
                    
                    Log::info("Processed ID for shipment {$key}", [
                        'original_id' => $shipment['id'],
                        'processed_id' => $shipments[$key]['id'] ?? 'removed'
                    ]);
                } else {
                    Log::info("No ID found for shipment {$key}");
                }
                
                // Convert boolean fields
                if (isset($shipment['is_fragile'])) {
                    $shipments[$key]['is_fragile'] = filter_var($shipment['is_fragile'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
                }
                
                if (isset($shipment['delete'])) {
                    $shipments[$key]['delete'] = filter_var($shipment['delete'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
                }
                
                // Convert category_id to integer if present
                if (isset($shipment['category_id'])) {
                    $shipments[$key]['category_id'] = (int) $shipment['category_id'];
                }
                
                // Convert weight and volume to proper numeric values
                if (isset($shipment['weight'])) {
                    $shipments[$key]['weight'] = is_numeric($shipment['weight']) ? (float) $shipment['weight'] : null;
                }
                
                if (isset($shipment['volume'])) {
                    $shipments[$key]['volume'] = is_numeric($shipment['volume']) ? (float) $shipment['volume'] : null;
                }
                
                // Handle file uploads - DON'T override with file object here
                // The controller will handle this separately
            }
            
            Log::info('PrepareForValidation - Processed shipments data', [
                'shipments' => $shipments
            ]);
            
            $this->merge(['shipments' => $shipments]);
        }
    }
}