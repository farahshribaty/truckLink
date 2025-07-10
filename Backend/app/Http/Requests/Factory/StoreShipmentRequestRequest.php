<?php

namespace App\Http\Requests\Factory;

use App\Enums\AccountStatus;
use App\Enums\ShippingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShipmentRequestRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // Check if the user is authenticated first
        if (!auth('factory')->check()) {
            return false;
        }
        
        $user = auth('factory')->user();
        
        // 1. Check if the user is a factory user
        if (!$user->is_factory) {
            return false;
        }
        
        // 2. Check if the user has an associated factory
        if (!$user->factory) {
            return false;
        }
        
        // 3. Verify that the user account is verified using AccountStatus enum
        return $user->account_status === AccountStatus::VERIFIED->value;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules()
    {
        return [
            'factory_address_id' => 'required|exists:factory_addresses,id',
            'customs_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // 5MB
            'shipping_type' => [
                'required',
                'integer',
                Rule::in([
                    ShippingType::DOOR_TO_DOOR->value,
                    ShippingType::PARTIAL->value,
                    ShippingType::Both->value
                ])
            ],
            'is_express' => 'required|boolean',
            
            // Recipient validation
            'receiver_name' => 'required|string|max:100',
            'receiver_phone' => 'required|string|max:20',
            'receiver_national_id' => 'required|string|max:30',
            'receiver_city_id' => 'required|exists:cities,id',
            'receiver_latitude' => 'required|numeric|between:-90,90',
            'receiver_longitude' => 'required|numeric|between:-180,180',
            'receiver_address' => 'required|string|max:500',
            
            // Shipment items validation
            'shipments' => 'required|array|min:1',
            'shipments.*.product_name' => 'required|string|max:100',
            'shipments.*.category_id' => 'required|exists:transferred_materials,id',
            'shipments.*.description' => 'nullable|string|max:500',
            'shipments.*.image' => 'nullable|file|mimes:jpg,jpeg,png|max:5120', // 5MB
            'shipments.*.is_fragile' => 'required|boolean',
            'shipments.*.weight' => 'required|numeric|min:0.01|max:99999.99',
            'shipments.*.volume' => 'required|numeric|min:0.01|max:99999.99',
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
            'factory_address_id.required' => __('messages.factory_address_required'),
            'factory_address_id.exists' => __('messages.factory_address_invalid'),
            'customs_document.required' => __('messages.customs_document_required'),
            'customs_document.mimes' => __('messages.customs_document_format_invalid'),
            'customs_document.file' => __('messages.customs_document_must_be_file'),
            'customs_document.max' => __('messages.customs_document_size_exceeded'),
            'customs_document.uploaded' => __('messages.customs_document_failed_upload'),
            'shipping_type.required' => __('messages.shipping_type_required'),
            'shipping_type.in' => __('messages.shipping_type_invalid'),
            'is_express.required' => __('messages.is_express_required'),
            'is_express.boolean' => __('messages.is_express_invalid'),
            
            'receiver_name.required' => __('messages.receiver_name_required'),
            'receiver_phone.required' => __('messages.receiver_phone_required'),
            'receiver_national_id.required' => __('messages.receiver_national_id_required'),
            'receiver_city_id.required' => __('messages.receiver_city_required'),
            'receiver_city_id.exists' => __('messages.receiver_city_invalid'),
            'receiver_latitude.required' => __('messages.receiver_latitude_required'),
            'receiver_longitude.required' => __('messages.receiver_longitude_required'),
            'receiver_address.required' => __('messages.receiver_address_required'),
            'receiver_address.string' => __('messages.receiver_address_invalid'),
            'receiver_address.max' => __('messages.receiver_address_too_long'),
            
            'shipments.required' => __('messages.shipments_required'),
            'shipments.array' => __('messages.shipments_must_be_array'),
            'shipments.min' => __('messages.shipments_at_least_one'),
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
            'shipments.*.image.file' => __('messages.shipment_image_must_be_file'),
            'shipments.*.image.mimes' => __('messages.shipment_image_format_invalid'),
            'shipments.*.image.max' => __('messages.shipment_image_size_exceeded'),
            'shipments.*.image.uploaded' => __('messages.shipment_image_failed_upload'),
            'shipments.*.description.max' => __('messages.shipment_description_too_long'),
        ];
    }

    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        if ($this->has('is_express')) {
            $this->merge([
                'is_express' => filter_var($this->is_express, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false,
            ]);
        }
    
        if ($this->has('shipping_type')) {
            $this->merge([
                'shipping_type' => (int) $this->shipping_type,
            ]);
        }
    
        if ($this->has('shipments') && is_array($this->shipments)) {
            $shipments = $this->shipments;
            foreach ($shipments as $key => $shipment) {
                if (isset($shipment['is_fragile'])) {
                    $shipments[$key]['is_fragile'] = filter_var($shipment['is_fragile'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
                }
                
                // Convert weight and volume to proper numeric values
                if (isset($shipment['weight'])) {
                    $shipments[$key]['weight'] = is_numeric($shipment['weight']) ? (float) $shipment['weight'] : null;
                }
                
                if (isset($shipment['volume'])) {
                    $shipments[$key]['volume'] = is_numeric($shipment['volume']) ? (float) $shipment['volume'] : null;
                }
                
                $imageKey = "shipments.{$key}.image";
                if ($this->hasFile($imageKey)) {
                    $shipments[$key]['image'] = $this->file($imageKey);
                }
            }
            $this->merge(['shipments' => $shipments]);
        }
    }
}