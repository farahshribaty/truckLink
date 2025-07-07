<?php

namespace App\Services\Factory;

use App\Enums\FileType;
use App\Enums\ShipmentRequestEnum;
use App\Models\ShipmentRequest;
use App\Models\ShipmentRequestItem;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Filters\FactoryShipmentRequestFilter;
use App\Filters\FactoryMarketplaceFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class ShipmentRequestService
{
    public function store(FactoryUser $user, array $data): array
    {
        // Check if user has a factory
        if (!$user->factory) {
            return [
                'success' => false,
                'message' => 'messages.no_factory_associated',
                'error_type' => 'no_factory_associated'
            ];
        }

        DB::beginTransaction();
        try {
            // Upload customs document to factory_files table
            $customsDocumentId = null;
            if (isset($data['customs_document']) && $data['customs_document'] instanceof UploadedFile) {
                $customsFile = $this->uploadCustomsDocumentToFactoryFiles($user, $data['customs_document']);
                $customsDocumentId = $customsFile->id;
            } else {
                // Customs document is required
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.customs_document_required',
                    'error_type' => 'customs_document_required'
                ];
            }
            
            // Create shipment request
            $requestData = [
                'factory_id' => $user->factory->id,
                'shipment_company_id' => $data['shipment_company_id'] ?? null,
                'factory_address_id' => $data['factory_address_id'],
                'customs_document_id' => $customsDocumentId,
                'shipping_type' => $data['shipping_type'],
                'is_express' => $data['is_express'],
                'receiver_name' => $data['receiver_name'],
                'receiver_phone' => $data['receiver_phone'],
                'receiver_national_id' => $data['receiver_national_id'],
                'receiver_city_id' => $data['receiver_city_id'],
                'receiver_address' => $data['receiver_address'],
                'receiver_latitude' => $data['receiver_latitude'] ?? null,
                'receiver_longitude' => $data['receiver_longitude'] ?? null,
                'status' => ShipmentRequestEnum::Pending->value,
            ];
            
            $shipmentRequest = ShipmentRequest::create($requestData);
            
            // Process shipment items
            $this->processShipmentItems($shipmentRequest, $data['shipments']);
            
            DB::commit();
            
            $shipmentRequest = $shipmentRequest->fresh([
                'items.category', 
                'factoryAddress.city', 
                'receiverCity',
                'customsDocument'
            ]);
            
            return [
                'success' => true,
                'message' => 'messages.shipment_request_created',
                'data' => $shipmentRequest
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.shipment_request_creation_failed',
                'error_type' => 'shipment_request_creation_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function update(FactoryUser $user, int $id, array $data): array
    {
        // Check if user has a factory
        if (!$user->factory) {
            return [
                'success' => false,
                'message' => 'messages.no_factory_associated',
                'error_type' => 'no_factory_associated'
            ];
        }

        DB::beginTransaction();
        try {
            $shipmentRequest = ShipmentRequest::where('id', $id)
                ->where('factory_id', $user->factory->id)
                ->with('items')
                ->first();
                
            if (!$shipmentRequest) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_not_found',
                    'error_type' => 'shipment_request_not_found'
                ];
            }
                
            // Check if the request can be edited
            if (!$shipmentRequest->canBeEdited()) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_cannot_be_edited',
                    'error_type' => 'shipment_request_cannot_be_edited'
                ];
            }
            
            // Log incoming data for debugging
            Log::info('Update shipment request - incoming data', [
                'shipment_request_id' => $id,
                'data_keys' => array_keys($data),
                'has_shipments' => isset($data['shipments']),
                'shipments_data' => $data['shipments'] ?? 'not provided'
            ]);
            
            // Upload new customs document if provided
            if (isset($data['customs_document']) && $data['customs_document'] instanceof UploadedFile) {
                // Delete old customs document if exists
                if ($shipmentRequest->customs_document_id) {
                    $oldFile = FactoryFile::find($shipmentRequest->customs_document_id);
                    if ($oldFile) {
                        $oldFile->delete();
                    }
                }
                
                $customsFile = $this->uploadCustomsDocumentToFactoryFiles($user, $data['customs_document']);
                $data['customs_document_id'] = $customsFile->id;
            }
            
            // Remove old customs_document field from data array
            unset($data['customs_document']);
            
            // Separate shipments data from main data
            $shipmentsData = null;
            if (isset($data['shipments']) && is_array($data['shipments'])) {
                $shipmentsData = $data['shipments'];
                unset($data['shipments']);
                
                Log::info('Extracted shipments data', [
                    'shipments_count' => count($shipmentsData),
                    'shipments' => $shipmentsData
                ]);
            }
            
            // Update shipment request main data (without shipments)
            if (!empty($data)) {
                if (array_key_exists('shipment_company_id', $data)) {
                    $shipmentRequest->shipment_company_id = $data['shipment_company_id'];
                }
                $shipmentRequest->update($data);
                Log::info('Updated main shipment request data');
            }
            
            // Process shipment items if provided
            if ($shipmentsData !== null) {
                Log::info('Processing shipment items for update');
                $this->processShipmentItems($shipmentRequest, $shipmentsData, true);
            } else {
                Log::info('No shipments data provided, skipping items processing');
            }
            
            DB::commit();
            
            $shipmentRequest = $shipmentRequest->fresh([
                'items.category', 
                'factoryAddress.city', 
                'receiverCity',
                'customsDocument'
            ]);
            
            return [
                'success' => true,
                'message' => 'messages.shipment_request_updated_successfully',
                'data' => $shipmentRequest
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error updating shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'data' => $data
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.shipment_request_update_failed',
                'error_type' => 'shipment_request_update_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function delete(FactoryUser $user, int $id): array
    {
        // Check if user has a factory
        if (!$user->factory) {
            return [
                'success' => false,
                'message' => 'messages.no_factory_associated',
                'error_type' => 'no_factory_associated'
            ];
        }

        DB::beginTransaction();
        try {
            $shipmentRequest = ShipmentRequest::where('id', $id)
                ->where('factory_id', $user->factory->id)
                ->first();
                
            if (!$shipmentRequest) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_not_found',
                    'error_type' => 'shipment_request_not_found'
                ];
            }
                
            // Check if the request can be deleted
            if (!$shipmentRequest->canBeDeleted()) {
                DB::rollBack();
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_cannot_be_deleted',
                    'error_type' => 'shipment_request_cannot_be_deleted'
                ];
            }
            
            // Delete customs document from factory_files table
            if ($shipmentRequest->customs_document_id) {
                $customsFile = FactoryFile::find($shipmentRequest->customs_document_id);
                if ($customsFile) {
                    $customsFile->delete();
                }
            }
            
            // Delete shipment items images
            foreach ($shipmentRequest->items as $item) {
                if ($item->product_image) {
                    Storage::delete($item->product_image);
                }
            }
            
            // Delete shipment request (items will be cascade deleted)
            $shipmentRequest->delete();
            
            DB::commit();
            
            return [
                'success' => true,
                'message' => 'messages.shipment_request_deleted_successfully'
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error deleting shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.shipment_request_deletion_failed',
                'error_type' => 'shipment_request_deletion_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function getById(FactoryUser $user, int $id): array
    {
        try {
            $query = ShipmentRequest::with([
                'items.category', 
                'factoryAddress.city', 
                'receiverCity', 
                'factory',
                'customsDocument',
            ]);
            
            // If the user is a factory user, they can only see their own requests
            if ($user->is_factory) {
                // Check if user has a factory
                if (!$user->factory) {
                    return [
                        'success' => false,
                        'message' => 'messages.no_factory_associated',
                        'error_type' => 'no_factory_associated'
                    ];
                }
                
                $query->where('factory_id', $user->factory->id);
            }
            
            $shipmentRequest = $query->find($id);

            if (!$shipmentRequest) {
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_not_found',
                    'error_type' => 'shipment_request_not_found'
                ];
            }
            
            return [
                'success' => true,
                'message' => 'messages.shipment_request_fetched_successfully',
                'data' => $shipmentRequest
            ];
        } catch (Exception $e) {
            Log::error('Error fetching shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.shipment_request_fetch_failed',
                'error_type' => 'shipment_request_fetch_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    public function getAll(FactoryUser $user, FactoryShipmentRequestFilter $filter)
    {
        try {
            // Check if user has a factory
            if (!$user->factory) {
                throw new Exception('messages.no_factory_associated');
            }
            
            // Create base query with relationships
            $query = ShipmentRequest::with([
                'factory', 
                'factoryAddress.city', 
                'receiverCity',
                'items',
                'customsDocument',
            ]);
            
            // Factory users can only see their own requests
            if ($user->is_factory) {
                $query->where('factory_id', $user->factory->id);
            }
            
            return $filter->apply($query)->paginate($filter->perPage());
        } catch (Exception $e) {
            throw new Exception('messages.shipment_requests_fetch_failed: ' . $e->getMessage());
        }
    }
    
    public function getMarketplace(FactoryMarketplaceFilter $filter)
    {
            $query = ShipmentRequest::whereNull('accepted_offer_id')
                ->whereNull('shipment_company_id')
                ->with('factory', 'factoryAddress.city', 'receiverCity' , 'shipment');
            return $filter->apply($query)->paginate($filter->perPage());
    }

    public function showRequestDetails(int $shipmentRequestId)
    {
        $shipment_request = ShipmentRequest::with(
            'currentCompanyOffer','receiverCity','factoryAddress.city','items'
        )->find($shipmentRequestId);
    
        if (!$shipment_request) {
            throw new ModelNotFoundException(__('messages.shipment_request_not_found'));
        }
    
        return $shipment_request;
    }
    
    /**
     * Upload customs document to factory_files table using FileType enum.
     */
    private function uploadCustomsDocumentToFactoryFiles(FactoryUser $user, UploadedFile $file): FactoryFile
    {
        // Validate file extension
        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception('Invalid file extension. Allowed: ' . implode(', ', $allowedExtensions));
        }
        
        // Use the FactoryFile model's storeFile method to create the file record
        return FactoryFile::storeFile(
            $user->id, 
            FileType::Shipment_Customs_Document->value,
            $file
        );
    }
    
    /**
     * Process shipment items (create, update, delete) - COMPLETELY FIXED VERSION
     */
    private function processShipmentItems(ShipmentRequest $shipmentRequest, array $items, bool $isUpdate = false)
    {
        Log::info('=== Starting processShipmentItems ===', [
            'is_update' => $isUpdate,
            'items_count' => count($items),
            'shipment_request_id' => $shipmentRequest->id
        ]);

        // If update, handle existing items differently
        if ($isUpdate) {
            // Reload the shipment request with items to ensure we have fresh data
            $shipmentRequest->load('items');
            
            // Get existing items with their IDs for reference
            $existingItems = $shipmentRequest->items->keyBy('id');
            $existingItemIds = $existingItems->keys()->toArray();
            $processedItemIds = [];
            
            Log::info('Existing items information', [
                'existing_item_ids' => $existingItemIds,
                'existing_items_count' => count($existingItems),
                'existing_items_details' => $existingItems->map(function($item) {
                    return [
                        'id' => $item->id,
                        'product_name' => $item->product_name,
                        'has_image' => !empty($item->product_image)
                    ];
                })->toArray()
            ]);
            
            foreach ($items as $index => $item) {
                Log::info("=== Processing item {$index} ===", [
                    'item_data' => $item,
                    'has_id' => isset($item['id']),
                    'id_value' => $item['id'] ?? 'null',
                    'id_type' => isset($item['id']) ? gettype($item['id']) : 'not set'
                ]);

                // If item has ID, it's an existing item to update
                if (isset($item['id']) && !empty($item['id']) && is_numeric($item['id'])) {
                    $itemId = (int) $item['id'];
                    
                    Log::info("Item {$index} has valid ID: {$itemId}");
                    
                    // التحقق من أن الـ item موجود فعلاً في الـ existing items
                    if (!$existingItems->has($itemId)) {
                        Log::warning("Item with ID {$itemId} not found in existing items, creating as new");
                        $this->createShipmentItem($shipmentRequest, $item);
                        continue;
                    }
                    
                    // التحقق من أن الـ item ينتمي لهذا الـ shipment request
                    $existingItem = $existingItems->get($itemId);
                    if ($existingItem->shipment_request_id != $shipmentRequest->id) {
                        Log::error("Item {$itemId} does not belong to shipment request {$shipmentRequest->id}");
                        continue;
                    }
                    
                    $processedItemIds[] = $itemId;
                    
                    // Check if this item should be deleted
                    if (isset($item['delete']) && $item['delete']) {
                        Log::info("Deleting item with ID: {$itemId}");
                        
                        // Delete product image if exists
                        if ($existingItem->product_image) {
                            Storage::delete($existingItem->product_image);
                            Log::info("Deleted image: " . $existingItem->product_image);
                        }
                        
                        $existingItem->delete();
                        Log::info("Successfully deleted item with ID: {$itemId}");
                        continue;
                    }
                    
                    // Prepare update data for existing item
                    $itemData = [
                        'product_name' => $item['product_name'],
                        'transferred_materials_id' => $item['category_id'],
                        'description' => $item['description'] ?? null,
                        'is_fragile' => $item['is_fragile'],
                        'weight' => $item['weight'] ?? null,
                        'volume' => $item['volume'] ?? null,
                    ];
                    
                    Log::info("Preparing to update item {$itemId}", ['update_data' => $itemData]);
                    
                    // Handle product image update - ONLY if new image is provided
                    if (isset($item['image']) && $item['image'] instanceof UploadedFile) {
                        Log::info("New image provided for item {$itemId}");
                        
                        // Delete old image if exists
                        if ($existingItem->product_image) {
                            Storage::delete($existingItem->product_image);
                            Log::info("Deleted old image: " . $existingItem->product_image);
                        }
                        
                        $imagePath = $this->uploadProductImage($shipmentRequest, $item['image']);
                        $itemData['product_image'] = $imagePath;
                        Log::info("Uploaded new image: {$imagePath}");
                    } else {
                        Log::info("No new image for item {$itemId}, preserving existing image");
                    }
                    
                    // Update the existing item
                    $updated = $existingItem->update($itemData);
                    
                    if ($updated) {
                        Log::info("Successfully updated item with ID: {$itemId}");
                    } else {
                        Log::error("Failed to update item with ID: {$itemId}");
                    }
                }
                // If item doesn't have ID or has invalid ID, create new item
                else {
                    Log::info("Item {$index} has no valid ID, creating new item");
                    $newItem = $this->createShipmentItem($shipmentRequest, $item);
                    Log::info("Created new item with ID: " . $newItem->id);
                }
            }
            
            // Delete items that weren't processed (orphaned items)
            $itemsToDelete = array_diff($existingItemIds, $processedItemIds);
            if (!empty($itemsToDelete)) {
                Log::info("Found orphaned items to delete", ['ids' => $itemsToDelete]);
                
                foreach ($itemsToDelete as $itemIdToDelete) {
                    $itemToDelete = $existingItems->get($itemIdToDelete);
                    if ($itemToDelete) {
                        // Delete product image if exists
                        if ($itemToDelete->product_image) {
                            Storage::delete($itemToDelete->product_image);
                            Log::info("Deleted orphaned item image: " . $itemToDelete->product_image);
                        }
                        
                        $itemToDelete->delete();
                        Log::info("Deleted orphaned item with ID: {$itemIdToDelete}");
                    }
                }
            }
            
            Log::info('=== Update processing completed ===', [
                'processed_item_ids' => $processedItemIds,
                'deleted_item_ids' => $itemsToDelete
            ]);
        }
        // For new shipment requests, simply create all items
        else {
            Log::info('Creating new shipment request items');
            foreach ($items as $index => $item) {
                $newItem = $this->createShipmentItem($shipmentRequest, $item);
                Log::info("Created new item {$index} with ID: " . $newItem->id);
            }
        }
        
        Log::info('=== Finished processShipmentItems ===');
    }
    
    /**
     * Create a new shipment item with robust image handling.
     */
    private function createShipmentItem(ShipmentRequest $shipmentRequest, array $item)
    {
        $itemData = [
            'shipment_request_id' => $shipmentRequest->id,
            'transferred_materials_id' => $item['category_id'],
            'product_name' => $item['product_name'],
            'description' => $item['description'] ?? null,
            'is_fragile' => $item['is_fragile'],
            'product_image' => null, // Default to null
            'weight' =>  $item['weight'],
            'volume' => $item['volume'],
        ];
        
        // Debug log the item data
        Log::debug('Processing shipment item', [
            'item_data' => $item,
            'has_image' => isset($item['image']),
            'image_type' => isset($item['image']) ? gettype($item['image']) : 'none'
        ]);
        
        // Process image if it exists
        if (!empty($item['image'])) {
            try {
                // If it's a file path string, check if it exists
                if (is_string($item['image']) && file_exists($item['image'])) {
                    $mimetype = mime_content_type($item['image']);
                    $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];
                    
                    if (in_array($mimetype, $allowedMimes)) {
                        // Create UploadedFile from path
                        $file = new UploadedFile(
                            $item['image'],
                            basename($item['image']),
                            $mimetype,
                            null,
                            true
                        );
                        $imagePath = $this->uploadProductImage($shipmentRequest, $file);
                        $itemData['product_image'] = $imagePath;
                        Log::info('Processed string path as image', ['path' => $imagePath]);
                    }
                }
                // If it's an UploadedFile instance
                elseif ($item['image'] instanceof UploadedFile) {
                    if ($item['image']->isValid()) {
                        $imagePath = $this->uploadProductImage($shipmentRequest, $item['image']);
                        $itemData['product_image'] = $imagePath;
                        Log::info('Successfully processed UploadedFile', ['path' => $imagePath]);
                    } else {
                        Log::error('Invalid uploaded file', [
                            'error' => $item['image']->getError(),
                            'error_message' => $item['image']->getErrorMessage()
                        ]);
                    }
                }
                // Handle array format (from some form submissions)
                elseif (is_array($item['image']) && isset($item['image']['tmp_name'])) {
                    if (file_exists($item['image']['tmp_name'])) {
                        $file = new UploadedFile(
                            $item['image']['tmp_name'],
                            $item['image']['name'],
                            $item['image']['type'],
                            $item['image']['error'],
                            true
                        );
                        $imagePath = $this->uploadProductImage($shipmentRequest, $file);
                        $itemData['product_image'] = $imagePath;
                        Log::info('Processed array-format image', ['path' => $imagePath]);
                    }
                } else {
                    Log::warning('Unrecognized image format', [
                        'type' => gettype($item['image']),
                        'value' => $item['image']
                    ]);
                }
            } catch (\Exception $e) {
                Log::error('Error processing image: ' . $e->getMessage(), [
                    'exception' => $e,
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }
        
        // Create the item and log the result for debugging
        $createdItem = ShipmentRequestItem::create($itemData);
        Log::info('Shipment item created', [
            'id' => $createdItem->id,
            'has_image' => !empty($createdItem->product_image),
            'image_path' => $createdItem->product_image
        ]);
        
        return $createdItem;
    }
/**
     * Cancel an existing shipment request.
     */
    public function cancel(FactoryUser $user, int $id): array
    {
        // Check if user has a factory
        if (!$user->factory) {
            Log::warning('Cancel shipment request failed: No factory associated', [
                'user_id' => $user->id
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.no_factory_associated',
                'error_type' => 'no_factory_associated'
            ];
        }

        DB::beginTransaction();
        try {
            $shipmentRequest = ShipmentRequest::where('id', $id)
                ->where('factory_id', $user->factory->id)
                ->with(['items.category', 'factoryAddress.city', 'receiverCity', 'customsDocument'])
                ->first();
                
            if (!$shipmentRequest) {
                DB::rollBack();
                Log::warning('Cancel shipment request failed: Request not found', [
                    'shipment_request_id' => $id,
                    'factory_id' => $user->factory->id
                ]);
                
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_not_found',
                    'error_type' => 'shipment_request_not_found'
                ];
            }
            
            // Check if the request can be cancelled
            if (!$this->canBeCancelled($shipmentRequest)) {
                DB::rollBack();
                Log::warning('Cancel shipment request failed: Cannot be cancelled', [
                    'shipment_request_id' => $id,
                    'current_status' => $shipmentRequest->status,
                    'offers_count' => $shipmentRequest->offers_count,
                    'accepted_offer_id' => $shipmentRequest->accepted_offer_id
                ]);
                
                return [
                    'success' => false,
                    'message' => 'messages.shipment_request_cannot_be_cancelled',
                    'error_type' => 'shipment_request_cannot_be_cancelled'
                ];
            }
            
            // Update status to Canceled
            $shipmentRequest->update([
                'status' => ShipmentRequestEnum::Canceled->value
            ]);
            
            DB::commit();
            
            Log::info('Shipment request cancelled successfully', [
                'shipment_request_id' => $id,
                'factory_id' => $user->factory->id
            ]);
            
            return [
                'success' => true,
                'message' => 'messages.shipment_request_cancelled_successfully',
                'data' => $shipmentRequest->fresh([
                    'items.category', 
                    'factoryAddress.city', 
                    'receiverCity',
                    'customsDocument'
                ])
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error cancelling shipment request: ' . $e->getMessage(), [
                'shipment_request_id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.shipment_request_cancellation_failed',
                'error_type' => 'shipment_request_cancellation_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Check if the shipment request can be cancelled.
     * A request can be cancelled only if:
     * 1. Status is Pending
     * 2. No offers have been accepted (accepted_offer_id is null)
     * 3. Optionally: No offers exist at all (offers_count is 0) - uncomment if needed
     */
    private function canBeCancelled(ShipmentRequest $shipmentRequest): bool
    {
        // Must be in Pending status
        if ($shipmentRequest->status !== ShipmentRequestEnum::Pending->value) {
            Log::info('Cannot cancel: Status is not Pending', [
                'current_status' => $shipmentRequest->status,
                'pending_status' => ShipmentRequestEnum::Pending->value
            ]);
            return false;
        }
        
        // Must not have an accepted offer
        if ($shipmentRequest->accepted_offer_id !== null) {
            Log::info('Cannot cancel: Has accepted offer', [
                'accepted_offer_id' => $shipmentRequest->accepted_offer_id
            ]);
            return false;
        }
        
   
        
        return true;
    }
    /**
     * Upload product image with comprehensive error handling.
     */
    private function uploadProductImage(ShipmentRequest $shipmentRequest, UploadedFile $file)
    {
        // Debug log
        Log::debug('Starting image upload process', [
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'error' => $file->getError()
        ]);

        // Validate file extension
        $extension = strtolower($file->getClientOriginalExtension());
        if (empty($extension)) {
            $extension = strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION));
        }
        
        // If extension is still empty, try to determine from mime type
        if (empty($extension)) {
            $mime = $file->getMimeType();
            $extensionMap = [
                'image/jpeg' => 'jpg',
                'image/jpg' => 'jpg',
                'image/png' => 'png'
            ];
            $extension = $extensionMap[$mime] ?? '';
        }
        
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception("Invalid file extension: '$extension'. Allowed: " . implode(', ', $allowedExtensions));
        }
        
        // Check file size
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file->getSize() > $maxSize) {
            throw new Exception('File size exceeds the maximum allowed (5MB)');
        }
        
        // Create a unique filename
        $filename = 'product_img_' . time() . '_' . Str::random(10) . '.' . $extension;
        $path = 'factory_files/' . $shipmentRequest->factory_id . '/shipment_items';
        
        // Ensure the directory exists in both public and storage
        $fullPath = storage_path('app/public/' . $path);
        if (!file_exists($fullPath)) {
            if (!mkdir($fullPath, 0755, true)) {
                Log::error('Failed to create directory', ['path' => $fullPath]);
                throw new Exception('Failed to create storage directory');
            }
        }
        
        // Try to store file with robust error handling
        try {
            // First, try the standard way
            $storedPath = $file->storeAs($path, $filename, 'public');
            
            if (!$storedPath) {
                // If that fails, try a more manual approach
                Log::warning('First storage attempt failed, trying manual method');
                $manualPath = $fullPath . '/' . $filename;
                if (copy($file->getRealPath(), $manualPath)) {
                    $storedPath = $path . '/' . $filename;
                    chmod($manualPath, 0644); // Set proper permissions
                } else {
                    throw new Exception('Manual file copy failed');
                }
            }
            
            // Verify the file was actually stored
            if (!Storage::disk('public')->exists($storedPath)) {
                throw new Exception('File was not found after storage operation');
            }
            
            Log::info('Product image stored successfully', [
                'path' => $storedPath, 
                'full_path' => storage_path('app/public/' . $storedPath)
            ]);
            
            return $storedPath;
        } catch (\Exception $e) {
            Log::error('Failed to store product image: ' . $e->getMessage(), [
                'exception' => $e,
                'trace' => $e->getTraceAsString()
            ]);
            throw new Exception('Failed to store product image: ' . $e->getMessage());
        }
    }
}