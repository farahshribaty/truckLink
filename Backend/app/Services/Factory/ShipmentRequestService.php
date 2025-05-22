<?php

namespace App\Services\Factory;

use App\Enums\AccountStatus;
use App\Enums\FileType;
use App\Enums\ShipmentRequestEnum;
use App\Enums\ShippingType;
use App\Models\ShipmentRequest;
use App\Models\ShipmentRequestItem;
use App\Models\FactoryUser;
use App\Models\FactoryFile;
use App\Http\Resources\Factory\ShipmentRequestResource;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Exception;

class ShipmentRequestService
{
    /**
     * Create a new shipment request.
     *
     * @param FactoryUser $user
     * @param array $data
     * @return JsonResponse
     */
    public function store(FactoryUser $user, array $data): JsonResponse
    {
        // Verify that the user account is verified
        if ($user->account_status !== AccountStatus::VERIFIED->value) {
            return ResponseHelper::error(
                'messages.account_not_verified',
                null,
                ['error_type' => 'account_not_verified']
            );
        }

        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error(
                'messages.no_factory_associated',
                null,
                ['error_type' => 'no_factory_associated']
            );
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
                return ResponseHelper::error(
                    'messages.customs_document_required',
                    null,
                    ['error_type' => 'customs_document_required']
                );
            }
            
            // Create shipment request
            $requestData = [
                'factory_id' => $user->factory->id,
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
            
            return ResponseHelper::success(
                'messages.shipment_request_created',
                new ShipmentRequestResource($shipmentRequest)
            );
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error creating shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.shipment_request_creation_failed',
                null,
                ['error_type' => 'shipment_request_creation_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
/**
 * Update an existing shipment request - FIXED VERSION
 *
 * @param FactoryUser $user
 * @param int $id
 * @param array $data
 * @return JsonResponse
 */
public function update(FactoryUser $user, int $id, array $data): JsonResponse
{
    // Verify that the user account is verified
    if ($user->account_status !== AccountStatus::VERIFIED->value) {
        return ResponseHelper::error(
            'messages.account_not_verified',
            null,
            ['error_type' => 'account_not_verified']
        );
    }

    // Check if user has a factory
    if (!$user->factory) {
        return ResponseHelper::error(
            'messages.no_factory_associated',
            null,
            ['error_type' => 'no_factory_associated']
        );
    }

    DB::beginTransaction();
    try {
        $shipmentRequest = ShipmentRequest::where('id', $id)
            ->where('factory_id', $user->factory->id)
            ->with('items') // تأكد من تحميل العلاقة
            ->first();
            
        if (!$shipmentRequest) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.shipment_request_not_found',
                null,
                ['error_type' => 'shipment_request_not_found']
            );
        }
            
        // Check if the request can be edited
        if (!$shipmentRequest->canBeEdited()) {
            DB::rollBack();
            return ResponseHelper::error(
                'messages.shipment_request_cannot_be_edited',
                null,
                ['error_type' => 'shipment_request_cannot_be_edited']
            );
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
                    $oldFile->delete(); // This will trigger the delete event in the model to remove the file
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
            unset($data['shipments']); // Remove from main data to avoid issues
            
            Log::info('Extracted shipments data', [
                'shipments_count' => count($shipmentsData),
                'shipments' => $shipmentsData
            ]);
        }
        
        // Update shipment request main data (without shipments)
        if (!empty($data)) {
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
        
        return ResponseHelper::success(
            'messages.shipment_request_updated_successfully',
            new ShipmentRequestResource($shipmentRequest)
        );
    } catch (Exception $e) {
        DB::rollBack();
        Log::error('Error updating shipment request: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString(),
            'data' => $data
        ]);
        
        return ResponseHelper::error(
            'messages.shipment_request_update_failed',
            null,
            ['error_type' => 'shipment_request_update_failed', 'error' => $e->getMessage()]
        );
    }
}
    
    /**
     * Delete a shipment request.
     *
     * @param FactoryUser $user
     * @param int $id
     * @return JsonResponse
     */
    public function delete(FactoryUser $user, int $id): JsonResponse
    {
        // Verify that the user account is verified
        if ($user->account_status !== AccountStatus::VERIFIED->value) {
            return ResponseHelper::error(
                'messages.account_not_verified',
                null,
                ['error_type' => 'account_not_verified']
            );
        }

        // Check if user has a factory
        if (!$user->factory) {
            return ResponseHelper::error(
                'messages.no_factory_associated',
                null,
                ['error_type' => 'no_factory_associated']
            );
        }

        DB::beginTransaction();
        try {
            $shipmentRequest = ShipmentRequest::where('id', $id)
                ->where('factory_id', $user->factory->id)
                ->first();
                
            if (!$shipmentRequest) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.shipment_request_not_found',
                    null,
                    ['error_type' => 'shipment_request_not_found']
                );
            }
                
            // Check if the request can be deleted
            if (!$shipmentRequest->canBeDeleted()) {
                DB::rollBack();
                return ResponseHelper::error(
                    'messages.shipment_request_cannot_be_deleted',
                    null,
                    ['error_type' => 'shipment_request_cannot_be_deleted']
                );
            }
            
            // Delete customs document from factory_files table
            if ($shipmentRequest->customs_document_id) {
                $customsFile = FactoryFile::find($shipmentRequest->customs_document_id);
                if ($customsFile) {
                    $customsFile->delete(); // This will trigger the delete event in the model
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
            
            return ResponseHelper::success('messages.shipment_request_deleted_successfully');
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Error deleting shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.shipment_request_deletion_failed',
                null,
                ['error_type' => 'shipment_request_deletion_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload customs document to factory_files table using FileType enum.
     *
     * @param FactoryUser $user
     * @param UploadedFile $file
     * @return FactoryFile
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
     * Get a single shipment request by ID.
     *
     * @param FactoryUser $user
     * @param int $id
     * @return JsonResponse
     */
    public function getById(FactoryUser $user, int $id): JsonResponse
    {
        // Verify that the user account is verified
        if ($user->account_status !== AccountStatus::VERIFIED->value) {
            return ResponseHelper::error(
                'messages.account_not_verified',
                null,
                ['error_type' => 'account_not_verified']
            );
        }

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
                    return ResponseHelper::error(
                        'messages.no_factory_associated',
                        null,
                        ['error_type' => 'no_factory_associated']
                    );
                }
                
                $query->where('factory_id', $user->factory->id);
            }
            
            $shipmentRequest = $query->find($id);

            if (!$shipmentRequest) {
                return ResponseHelper::error(
                    'messages.shipment_request_not_found',
                    null,
                    ['error_type' => 'shipment_request_not_found']
                );
            }
            
            return ResponseHelper::success(
                'messages.shipment_request_fetched_successfully',
                new ShipmentRequestResource($shipmentRequest)
            );
        } catch (Exception $e) {
            Log::error('Error fetching shipment request: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.shipment_request_fetch_failed',
                null,
                ['error_type' => 'shipment_request_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
/**
 * Get all shipment requests for a factory.
 *
 * @param FactoryUser $user
 * @param array $filters
 * @return JsonResponse
 */
public function getAll(FactoryUser $user, array $filters = []): JsonResponse
{
    // Verify that the user account is verified
    if ($user->account_status !== AccountStatus::VERIFIED->value) {
        return ResponseHelper::error(
            'messages.account_not_verified',
            null,
            ['error_type' => 'account_not_verified']
        );
    }   

    try {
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
            // Check if user has a factory
            if (!$user->factory) {
                return ResponseHelper::error(
                    'messages.no_factory_associated',
                    null,
                    ['error_type' => 'no_factory_associated']
                );
            }
            
            $query->where('factory_id', $user->factory->id);
        }
        
        // Apply filters
        if (isset($filters['status']) && is_numeric($filters['status'])) {
            $query->where('status', (int)$filters['status']);
        }
        
        if (isset($filters['type']) && is_numeric($filters['type'])) {
            $query->where('shipping_type', (int)$filters['type']);
        }
        
        if (isset($filters['is_express'])) {
            $query->where('is_express', filter_var($filters['is_express'], FILTER_VALIDATE_BOOLEAN));
        }
        
        // Apply sorting (optional)
        if (isset($filters['sort'])) {
            switch ($filters['sort']) {
                case 'date_asc':
                    $query->orderBy('created_at', 'asc');
                    break;
                case 'date_desc':
                    $query->orderBy('created_at', 'desc');
                    break;
                default:
                    $query->latest();
            }
        } else {
            $query->latest();
        }
        
        // Apply pagination
        $perPage = $filters['per_page'] ?? 15;
        $shipmentRequests = $query->paginate($perPage);
        
        // Return response with resources
        return ResponseHelper::success(
            'messages.shipment_requests_fetched_successfully',
            [
                'data' => ShipmentRequestResource::collection($shipmentRequests),
                'pagination' => [
                    'total' => $shipmentRequests->total(),
                    'per_page' => $shipmentRequests->perPage(),
                    'current_page' => $shipmentRequests->currentPage(),
                    'last_page' => $shipmentRequests->lastPage(),
                ]
            ]
        );
    } catch (Exception $e) {
        Log::error('Error fetching shipment requests: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        
        return ResponseHelper::error(
            'messages.shipment_requests_fetch_failed',
            null,
            ['error_type' => 'shipment_requests_fetch_failed', 'error' => $e->getMessage()]
        );
    }
}
    
    /**
     * Get the marketplace of public shipment requests.
     *
     * @param array $filters
     * @return JsonResponse
     */
    public function getMarketplace(array $filters = []): JsonResponse
    {
        try {
            $query = ShipmentRequest::with(['factory', 'factoryAddress.city', 'receiverCity'])
                ->where('status', ShipmentRequestEnum::Pending->value)
                // Only show requests from verified factories
                ->whereHas('factory.user', function($query) {
                    $query->where('account_status', AccountStatus::VERIFIED->value);
                });
            
            // Apply filters
            if (isset($filters['type']) && is_numeric($filters['type'])) {
                $query->where('shipping_type', (int)$filters['type']);
            }
            
            if (isset($filters['is_express'])) {
                $query->where('is_express', filter_var($filters['is_express'], FILTER_VALIDATE_BOOLEAN));
            }
            
            if (isset($filters['city_id'])) {
                $query->whereHas('factoryAddress', function ($q) use ($filters) {
                    $q->where('city_id', $filters['city_id']);
                });
            }
            
            $perPage = $filters['per_page'] ?? 15;
            $shipmentRequests = $query->latest()->paginate($perPage);
            
            return ResponseHelper::success(
                'messages.marketplace_requests_fetched_successfully',
                [
                    'data' => ShipmentRequestResource::collection($shipmentRequests),
                    'pagination' => [
                        'total' => $shipmentRequests->total(),
                        'per_page' => $shipmentRequests->perPage(),
                        'current_page' => $shipmentRequests->currentPage(),
                        'last_page' => $shipmentRequests->lastPage(),
                    ]
                ]
            );
        } catch (Exception $e) {
            Log::error('Error fetching marketplace requests: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.marketplace_requests_fetch_failed',
                null,
                ['error_type' => 'marketplace_requests_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload customs document using FileType enum.
     *
     * @param FactoryUser $user
     * @param UploadedFile $file
     * @return string
     */
    private function uploadCustomsDocument(FactoryUser $user, UploadedFile $file)
    {
        // Validate file extension
        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
        
        if (!in_array($extension, $allowedExtensions)) {
            throw new Exception('Invalid file extension. Allowed: ' . implode(', ', $allowedExtensions));
        }
        
        // Create folder path using FileType enum
        $folderPath = strtolower(str_replace('_', '-', FileType::Customs_Declaration->name));
        
        // Create a unique filename
        $filename = $folderPath . '_' . time() . '_' . Str::random(10) . '.' . $extension;
        $path = 'factory_files/' . $user->factory->id . '/' . $folderPath;
        
        return $file->storeAs($path, $filename, 'public');
    }
    
/**
 * Process shipment items (create, update, delete) - COMPLETELY FIXED VERSION
 *
 * @param ShipmentRequest $shipmentRequest
 * @param array $items
 * @param bool $isUpdate
 * @return void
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
 *
 * @param ShipmentRequest $shipmentRequest
 * @param array $item
 * @return ShipmentRequestItem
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
 * Upload product image with comprehensive error handling.
 *
 * @param ShipmentRequest $shipmentRequest
 * @param UploadedFile $file
 * @return string
 * @throws \Exception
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