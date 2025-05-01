<?php

namespace App\Http\Requests\Factory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

abstract class BaseShipmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::guard('factory')->check() && Auth::guard('factory')->user()->is_verified;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // Log request data for debugging
        if (app()->environment('local', 'development')) {
            Log::info('Shipment Request [' . get_class($this) . ']', [
                'method' => $this->method(),
                'content_type' => $this->header('Content-Type'),
                'data' => $this->all(),
            ]);
        }
        
        // Convert string values to appropriate types
        $this->mergeIsInstant();
        $this->mergeIsBreakable();
        
        // Handle JSON content if needed
        $this->mergeJsonContent();
    }
    
    /**
     * Convert is_instant string to boolean.
     */
    protected function mergeIsInstant()
    {
        if ($this->has('is_instant') && is_string($this->input('is_instant'))) {
            $this->merge([
                'is_instant' => in_array(strtolower($this->input('is_instant')), ['true', '1', 'yes', 'on']),
            ]);
        }
    }
    
    /**
     * Convert is_breakable strings in shipments to boolean.
     */
    protected function mergeIsBreakable()
    {
        if ($this->has('shipments') && is_array($this->input('shipments'))) {
            $shipments = $this->input('shipments');
            
            foreach ($shipments as $key => $shipment) {
                if (isset($shipment['is_breakable']) && is_string($shipment['is_breakable'])) {
                    $shipments[$key]['is_breakable'] = in_array(
                        strtolower($shipment['is_breakable']), 
                        ['true', '1', 'yes', 'on']
                    );
                }
            }
            
            $this->merge(['shipments' => $shipments]);
        }
    }
    
    /**
     * Merge JSON content into request data if content type is JSON.
     */
    protected function mergeJsonContent()
    {
        if ( empty($this->all())) {
            $content = $this->getContent();
            $data = json_decode($content, true);
            
            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                $this->merge($data);
                
                // If JSON contains shipments, convert is_breakable
                if (isset($data['shipments'])) {
                    $this->mergeIsBreakable();
                }
                
                // If JSON contains is_instant, convert it
                if (isset($data['is_instant'])) {
                    $this->mergeIsInstant();
                }
            }
        }
    }
    
    /**
     * Check if request has JSON content type.
     */
    // protected function isJson(): bool
    // {
    //     $contentType = $this->header('Content-Type');
    //     return $contentType && (
    //         str_contains($contentType, 'application/json') || 
    //         str_contains($contentType, '+json')
    //     );
    // }
    
    /**
     * Get common error messages.
     */
    public function messages(): array
    {
        return [
            'factory_address_id.required' => __('messages.factory_address_required'),
            'factory_address_id.exists' => __('messages.factory_address_not_found'),
            'request_type.required' => __('messages.request_type_required'),
            'request_type.in' => __('messages.request_type_invalid'),
            'is_instant.required' => __('messages.is_instant_required'),
            'is_instant.boolean' => __('messages.is_instant_invalid'),
            'recipient_full_name.required' => __('messages.recipient_name_required'),
            'recipient_contact_number.required' => __('messages.recipient_contact_required'),
            'recipient_national_id.required' => __('messages.recipient_id_required'),
            'recipient_city_id.required' => __('messages.recipient_city_required'),
            'recipient_city_id.exists' => __('messages.city_not_found'),
            'recipient_latitude.required' => __('messages.recipient_location_required'),
            'recipient_longitude.required' => __('messages.recipient_location_required'),
            'shipments.required' => __('messages.shipments_required'),
            'shipments.min' => __('messages.at_least_one_shipment_required'),
            'shipments.*.name.required' => __('messages.shipment_name_required'),
            'shipments.*.category_id.required' => __('messages.shipment_category_required'),
            'shipments.*.category_id.exists' => __('messages.category_not_found'),
            'shipments.*.is_breakable.required' => __('messages.is_breakable_required'),
            'shipments.*.is_breakable.boolean' => __('messages.is_breakable_invalid'),
        ];
    }
}