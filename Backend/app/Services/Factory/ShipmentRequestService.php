<?php

namespace App\Services\Factory;

use App\Exceptions\Factory\FactoryException;
use App\Models\Factory;
use App\Models\ShipmentRequest;
use App\Models\ShipmentRecipient;
use App\Models\ShipmentItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShipmentRequestService
{
    /**
     * Create a new shipment request.
     *
     * @param Factory $factory
     * @param array $data
     * @return ShipmentRequest
     * @throws FactoryException
     */
    public function createShipmentRequest(Factory $factory, array $data): ShipmentRequest
    {
        try {
            DB::beginTransaction();
            
            // Check if factory is verified
            if (!$factory->user->is_verified) {
                throw new FactoryException(__('messages.factory_not_verified'));
            }
            
            // Check if the factory_address_id belongs to the factory
            $factoryAddressExists = $factory->addresses()->where('id', $data['factory_address_id'])->exists();
            if (!$factoryAddressExists) {
                throw new FactoryException(__('messages.factory_address_not_found'));
            }
            
            // Upload customs declaration if provided
            $customsDeclarationPath = null;
            if (isset($data['customs_declaration']) && $data['customs_declaration'] instanceof UploadedFile) {
                $customsDeclarationPath = $this->uploadFile(
                    $data['customs_declaration'], 
                    'shipment_requests/customs_declarations', 
                    'customs_decl'
                );
            }
            
            // Validate for door-to-door shipments (request_type = 0) - only one recipient allowed
            if ($data['request_type'] == 0 && count($data['recipients']) > 1) {
                throw new FactoryException(__('messages.door_to_door_only_one_recipient'));
            }
            
            // Create the shipment request
            $shipmentRequest = ShipmentRequest::create([
                'factory_id' => $factory->id,
                'factory_address_id' => $data['factory_address_id'],
                'customs_declaration' => $customsDeclarationPath,
                'request_type' => $data['request_type'],
                'is_instant' => $data['is_instant'],
                'status' => 'pending',
            ]);
            
            // Process recipients
            foreach ($data['recipients'] as $recipientData) {
                $this->createRecipientWithShipments($shipmentRequest, $recipientData);
            }
            
            // Log the shipment request creation
            Log::info("Shipment request created. ID: {$shipmentRequest->id}, Factory: {$factory->id}, Type: {$data['request_type']}");
            
            DB::commit();
            
            return $shipmentRequest->fresh(['recipients.shipments.category', 'recipients.city', 'factoryAddress']);
        } catch (FactoryException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error creating shipment request: " . $e->getMessage());
            throw new FactoryException(__('messages.shipment_request_creation_failed'), null, $e->getMessage());
        }
    }
    
    /**
     * Update an existing shipment request.
     *
     * @param ShipmentRequest $shipmentRequest
     * @param array $data
     * @return ShipmentRequest
     * @throws FactoryException
     */
    public function updateShipmentRequest(ShipmentRequest $shipmentRequest, array $data): ShipmentRequest
    {
        try {
            DB::beginTransaction();
            
            // Check if shipment request has offers
            if ($shipmentRequest->hasOffers()) {
                throw new FactoryException(__('messages.cannot_edit_shipment_with_offers'));
            }
            
            // Check if the request type is changing and validate recipient count
            if (isset($data['request_type']) && $data['request_type'] != $shipmentRequest->request_type) {
                if ($data['request_type'] == 0 && count($data['recipients']) > 1) {
                    throw new FactoryException(__('messages.door_to_door_only_one_recipient'));
                }
            }
            
            // Check if the factory_address_id belongs to the factory if provided
            if (isset($data['factory_address_id'])) {
                $factoryAddressExists = $shipmentRequest->factory->addresses()
                    ->where('id', $data['factory_address_id'])
                    ->exists();
                    
                if (!$factoryAddressExists) {
                    throw new FactoryException(__('messages.factory_address_not_found'));
                }
            }
            
            // Handle customs declaration update if provided
            if (isset($data['customs_declaration']) && $data['customs_declaration'] instanceof UploadedFile) {
                // Delete old customs declaration if exists
                if ($shipmentRequest->customs_declaration && Storage::exists($shipmentRequest->customs_declaration)) {
                    Storage::delete($shipmentRequest->customs_declaration);
                }
                
                // Upload new customs declaration
                $customsDeclarationPath = $this->uploadFile(
                    $data['customs_declaration'], 
                    'shipment_requests/customs_declarations', 
                    'customs_decl'
                );
                
                $data['customs_declaration'] = $customsDeclarationPath;
            } else {
                // Keep the existing value if not provided
                unset($data['customs_declaration']);
            }
            
            // Update the shipment request fields
            $shipmentRequest->update([
                'factory_address_id' => $data['factory_address_id'] ?? $shipmentRequest->factory_address_id,
                'customs_declaration' => $data['customs_declaration'] ?? $shipmentRequest->customs_declaration,
                'request_type' => $data['request_type'] ?? $shipmentRequest->request_type,
                'is_instant' => $data['is_instant'] ?? $shipmentRequest->is_instant,
            ]);
            
            // If recipients data is provided, update recipients
            if (isset($data['recipients']) && is_array($data['recipients'])) {
                // Delete all existing shipment items and their images
                foreach ($shipmentRequest->recipients as $recipient) {
                    foreach ($recipient->shipments as $shipment) {
                        // Delete shipment images if they exist
                        if ($shipment->image && Storage::exists($shipment->image)) {
                            Storage::delete($shipment->image);
                        }
                    }
                }
                
                // Delete all existing recipients (cascade will delete shipment items)
                $shipmentRequest->recipients()->delete();
                
                // Create new recipients with shipments
                foreach ($data['recipients'] as $recipientData) {
                    $this->createRecipientWithShipments($shipmentRequest, $recipientData);
                }
            }
            
            // Log the shipment request update
            Log::info("Shipment request updated. ID: {$shipmentRequest->id}");
            
            DB::commit();
            
            return $shipmentRequest->fresh(['recipients.shipments.category', 'recipients.city', 'factoryAddress']);
        } catch (FactoryException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error updating shipment request: " . $e->getMessage());
            throw new FactoryException(__('messages.shipment_request_update_failed'), null, $e->getMessage());
        }
    }
    
    /**
     * Delete a shipment request.
     *
     * @param ShipmentRequest $shipmentRequest
     * @return bool
     * @throws FactoryException
     */
    public function deleteShipmentRequest(ShipmentRequest $shipmentRequest): bool
    {
        try {
            DB::beginTransaction();
            
            // Check if shipment request has offers
            if ($shipmentRequest->hasOffers()) {
                throw new FactoryException(__('messages.cannot_delete_shipment_with_offers'));
            }
            
            // Delete customs declaration if exists
            if ($shipmentRequest->customs_declaration && Storage::exists($shipmentRequest->customs_declaration)) {
                Storage::delete($shipmentRequest->customs_declaration);
            }
            
            // Delete all shipment images
            foreach ($shipmentRequest->recipients as $recipient) {
                foreach ($recipient->shipments as $shipment) {
                    if ($shipment->image && Storage::exists($shipment->image)) {
                        Storage::delete($shipment->image);
                    }
                }
            }
            
            // Delete shipment request (cascade will handle recipients and items)
            $shipmentRequest->delete();
            
            // Log the shipment request deletion
            Log::info("Shipment request deleted. ID: {$shipmentRequest->id}");
            
            DB::commit();
            
            return true;
        } catch (FactoryException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Error deleting shipment request: " . $e->getMessage());
            throw new FactoryException(__('messages.shipment_request_deletion_failed'), null, $e->getMessage());
        }
    }
    
    /**
     * Create a recipient with shipment items.
     *
     * @param ShipmentRequest $shipmentRequest
     * @param array $recipientData
     * @return ShipmentRecipient
     */
    private function createRecipientWithShipments(ShipmentRequest $shipmentRequest, array $recipientData): ShipmentRecipient
    {
        // Create recipient
        $recipient = ShipmentRecipient::create([
            'shipment_request_id' => $shipmentRequest->id,
            'full_name' => $recipientData['full_name'],
            'contact_number' => $recipientData['contact_number'],
            'national_id' => $recipientData['national_id'],
            'city_id' => $recipientData['city_id'],
            'latitude' => $recipientData['latitude'],
            'longitude' => $recipientData['longitude'],
        ]);
        
        // Create shipment items for this recipient
        if (isset($recipientData['shipments']) && is_array($recipientData['shipments'])) {
            foreach ($recipientData['shipments'] as $shipmentData) {
                // Handle shipment image upload if provided
                $imagePath = null;
                if (isset($shipmentData['image_file']) && $shipmentData['image_file'] instanceof UploadedFile) {
                    $imagePath = $this->uploadFile(
                        $shipmentData['image_file'], 
                        "shipment_requests/{$shipmentRequest->id}/items", 
                        'item_img'
                    );
                }
                
                // Create shipment item
                ShipmentItem::create([
                    'shipment_recipient_id' => $recipient->id,
                    'name' => $shipmentData['name'],
                    'category_id' => $shipmentData['category_id'],
                    'description' => $shipmentData['description'] ?? null,
                    'image' => $imagePath,
                    'is_breakable' => $shipmentData['is_breakable'],
                ]);
            }
        }
        
        return $recipient;
    }
    
    /**
     * Upload a file to storage.
     *
     * @param UploadedFile $file
     * @param string $path
     * @param string $prefix
     * @return string
     */
    private function uploadFile(UploadedFile $file, string $path, string $prefix): string
    {
        // Create secure filename
        $safeFilename = $prefix . '_' . time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
        
        // Store file
        $filePath = $file->storeAs($path, $safeFilename, 'public');
        
        return $filePath;
    }
    
    /**
     * Get all shipment requests for a factory.
     *
     * @param Factory $factory
     * @param array $filters
     * @return \Illuminate\Pagination\LengthAwarePaginator
     */
    public function getFactoryShipmentRequests(Factory $factory, array $filters = [])
    {
        $query = ShipmentRequest::where('factory_id', $factory->id)
            ->with(['factoryAddress', 'recipients']);
            
        // Apply status filter if provided
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        
        // Apply request type filter if provided
        if (isset($filters['request_type']) && in_array($filters['request_type'], [0, 1])) {
            $query->where('request_type', $filters['request_type']);
        }
        
        // Apply is_instant filter if provided
        if (isset($filters['is_instant']) && in_array($filters['is_instant'], [0, 1])) {
            $query->where('is_instant', (bool)$filters['is_instant']);
        }
        
        // Apply date range filter if provided
        if (isset($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        
        if (isset($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        
        return $query->orderBy('created_at', 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }
    
    /**
     * Get shipment request detail.
     *
     * @param int $shipmentRequestId
     * @param Factory $factory
     * @return ShipmentRequest
     * @throws FactoryException
     */
    public function getShipmentRequestDetail(int $shipmentRequestId, Factory $factory): ShipmentRequest
    {
        $shipmentRequest = ShipmentRequest::with([
                'recipients.shipments.category', 
                'recipients.city', 
                'factoryAddress',
                'shippingOffers.shippingCompany'
            ])
            ->where('id', $shipmentRequestId)
            ->where('factory_id', $factory->id)
            ->first();
            
        if (!$shipmentRequest) {
            throw new FactoryException(__('messages.shipment_request_not_found'));
        }
        
        return $shipmentRequest;
    }
    
    /**
     * Get shipping offers for a shipment request.
     * 
     * @param int $shipmentRequestId
     * @param Factory $factory
     * @return ShipmentRequest
     * @throws FactoryException
     */
    public function getShipmentRequestOffers(int $shipmentRequestId, Factory $factory): ShipmentRequest
    {
        $shipmentRequest = ShipmentRequest::with(['shippingOffers.shippingCompany'])
            ->where('id', $shipmentRequestId)
            ->where('factory_id', $factory->id)
            ->first();
            
        if (!$shipmentRequest) {
            throw new FactoryException(__('messages.shipment_request_not_found'));
        }
        
        return $shipmentRequest;
    }
}