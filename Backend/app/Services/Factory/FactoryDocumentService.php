<?php

namespace App\Services\Factory;

use App\Models\FactoryFile;
use App\Models\ShipmentRequestItem;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Exception;
use App\Enums\FileType;

class FactoryDocumentService
{
    /**
     * List of allowed file extensions and their corresponding MIME types.
     *
     * @var array
     */
    protected $allowedFileTypes = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'doc' => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
    ];

    /**
     * Get a factory document for download.
     *
     * @param int $fileId
     * @return array
     */
    public function getDocumentForDownload(int $fileId): array
    {
        try {
            // Find the file
            $file = FactoryFile::findOrFail($fileId);
            
            // Check storage disk
            $disk = $this->determineDiskForFile($file);
            
            // Validate that the file exists in storage
            if (!Storage::disk($disk)->exists($file->file_path)) {
                // Try alternative paths
                if ($disk === 'public' && Storage::exists($file->file_path)) {
                    $disk = 'local';
                } elseif ($disk === 'local' && Storage::disk('public')->exists($file->file_path)) {
                    $disk = 'public';
                } else {
                    Log::warning("File not found in storage: {$file->file_path} on disk {$disk}");
                    return [
                        'success' => false,
                        'message' => 'messages.document_not_found',
                        'error_type' => 'document_not_found'
                    ];
                }
            }
            
            // Get the file path
            $filePath = Storage::disk($disk)->path($file->file_path);
            
            // Get the original filename or create one based on file type and extension
            $originalName = basename($file->file_path);
            $extension = pathinfo($file->file_path, PATHINFO_EXTENSION);
            
            // Generate filename based on file type label
            $fileTypeLabel = $file->file_type_label;
            $filename = Str::slug($fileTypeLabel) . '_' . $file->factory_user_id . '.' . $extension;
            
            // Log the download attempt
            Log::info("Document download successful. File ID: {$fileId}, Path: {$file->file_path}");
            
            // Return the file as a download response
            return [
                'success' => true,
                'file_path' => $filePath,
                'filename' => $filename,
                'content_type' => $this->getContentTypeByExtension($extension)
            ];
        } catch (Exception $e) {
            Log::error("Error downloading document: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => 'messages.document_download_failed',
                'error_type' => 'document_download_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Upload a factory document.
     *
     * @param int $factoryUserId
     * @param int|string $fileType
     * @param \Illuminate\Http\UploadedFile $file
     * @return JsonResponse
     */
    public function uploadDocument(int $factoryUserId, $fileType, $file): JsonResponse
    {
        try {
            // Validate file
            if (!$file->isValid()) {
                return ResponseHelper::error(
                    'messages.document_invalid',
                    null,
                    ['error_type' => 'document_invalid']
                );
            }
            
            // Check if the file type is a Commercial Register
            $isCommercialRegister = false;
            
            if (is_numeric($fileType)) {
                try {
                    $fileTypeEnum = FileType::from((int)$fileType);
                    $isCommercialRegister = $fileTypeEnum === FileType::Commercial_Register;
                } catch (\ValueError $e) {
                    // If invalid enum value, don't treat as Commercial Register
                }
            } elseif ($fileType === 'commercial_record') {
                $isCommercialRegister = true;
                // Convert to enum value
                $fileType = FileType::Commercial_Register->value;
            }
            
            // For Commercial Register documents, check if one already exists and update it
            if ($isCommercialRegister) {
                $existingFile = FactoryFile::commercialRegister()->forUser($factoryUserId)->first();
                
                if ($existingFile) {
                    return $this->updateExistingDocument($existingFile, $file);
                }
            }
            
            // Create a unique path based on the file type
            $extension = $file->getClientOriginalExtension();
            $folderName = $this->getFolderNameFromFileType($fileType);
            $path = 'factory_files/' . $factoryUserId . '/' . $folderName;
            $disk = $isCommercialRegister ? 'public' : 'local';

            // استخدم التشفير مثل شركة الشحن
            $fullPath = \App\Traits\HasFiles::storeEncryptedFile($file, $path, $disk);

            if (!$fullPath) {
                return ResponseHelper::error(
                    'messages.document_storage_failed',
                    null,
                    ['error_type' => 'document_storage_failed']
                );
            }
            
            // Create record in database
            $fileRecord = FactoryFile::create([
                'factory_user_id' => $factoryUserId,
                'file_type' => $fileType,
                'file_path' => $fullPath,
                'uploaded_at' => now(),
            ]);
            
            $fileTypeLabel = $fileRecord->file_type_label;
            \Log::info("Document uploaded successfully. ID: {$fileRecord->id}, Path: {$fullPath}, Type: {$fileTypeLabel}");
            
            return ResponseHelper::success(
                'messages.document_uploaded',
                $fileRecord
            );
        } catch (Exception $e) {
            \Log::error("Error uploading document: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.document_upload_failed',
                null,
                ['error_type' => 'document_upload_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Update an existing document with a new file.
     *
     * @param FactoryFile $existingFile
     * @param \Illuminate\Http\UploadedFile $newFile
     * @return JsonResponse
     */
    private function updateExistingDocument(FactoryFile $existingFile, $newFile): JsonResponse
    {
        try {
            // Get the old file path to delete later
            $oldFilePath = $existingFile->file_path;
            $oldDisk = $this->determineDiskForFile($existingFile);
            
            // Create a sanitized file name with randomness for security
            $extension = $newFile->getClientOriginalExtension();
            $safeFilename = time() . '_' . Str::random(10) . '.' . $extension;
            
            // Create a unique path based on the file type
            $folderName = $this->getFolderNameFromFileType($existingFile->file_type);
            $path = 'factory_files/' . $existingFile->factory_user_id . '/' . $folderName;
            
            // Store the new file on the public disk for commercial registers
            $disk = $existingFile->isCommercialRegister() ? 'public' : 'local';
            $newFilePath = $newFile->storeAs($path, $safeFilename, $disk);
            
            if (!$newFilePath) {
                return ResponseHelper::error(
                    'messages.document_storage_failed',
                    null,
                    ['error_type' => 'document_storage_failed']
                );
            }
            
            // Update the record with the new file path
            $existingFile->file_path = $newFilePath;
            $existingFile->uploaded_at = now();
            $existingFile->save();
            
            // Try to delete the old file after successful update
            if (Storage::disk($oldDisk)->exists($oldFilePath)) {
                Storage::disk($oldDisk)->delete($oldFilePath);
            } else {
                // Try alternative disks
                if ($oldDisk === 'public' && Storage::exists($oldFilePath)) {
                    Storage::delete($oldFilePath);
                } elseif ($oldDisk === 'local' && Storage::disk('public')->exists($oldFilePath)) {
                    Storage::disk('public')->delete($oldFilePath);
                }
            }
            
            // Log successful update
            $fileTypeLabel = $existingFile->file_type_label;
            Log::info("{$fileTypeLabel} updated successfully. ID: {$existingFile->id}, New Path: {$newFilePath}");
            
            $updateMessage = $existingFile->isCommercialRegister() ? 
                'messages.commercial_register_updated' : 
                'messages.document_updated';
                
            return ResponseHelper::success($updateMessage, $existingFile);
        } catch (Exception $e) {
            Log::error("Error updating document: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.document_update_failed',
                null,
                ['error_type' => 'document_update_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Delete a factory document.
     *
     * @param int $fileId
     * @return JsonResponse
     */
    public function deleteDocument(int $fileId): JsonResponse
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            
            // Determine the disk
            $disk = $this->determineDiskForFile($file);
            
            // Delete file from storage
            if (Storage::disk($disk)->exists($file->file_path)) {
                Storage::disk($disk)->delete($file->file_path);
            } else if ($disk === 'public' && Storage::exists($file->file_path)) {
                // Try the default disk if not found in public
                Storage::delete($file->file_path);
            } else if ($disk === 'local' && Storage::disk('public')->exists($file->file_path)) {
                // Try the public disk if not found in default
                Storage::disk('public')->delete($file->file_path);
            }
            
            // Before deleting, log the deletion for auditing
            $fileTypeLabel = $file->file_type_label;
            Log::info("{$fileTypeLabel} deleted: ID {$fileId}, Path: {$file->file_path}, User: {$file->factory_user_id}");
            
            // Delete record from database
            $file->delete();
            
            return ResponseHelper::success('messages.document_deleted');
        } catch (Exception $e) {
            Log::error("Error deleting document: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.document_deletion_failed',
                null,
                ['error_type' => 'document_deletion_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get folder name from file type.
     *
     * @param int|string $fileType
     * @return string
     */
    private function getFolderNameFromFileType($fileType): string
    {
        if (is_numeric($fileType)) {
            try {
                return strtolower(str_replace('_', '-', FileType::from((int)$fileType)->name));
            } catch (\ValueError $e) {
                return 'other-documents';
            }
        }
        
        // Legacy string support
        if ($fileType === 'commercial_record') {
            return 'commercial-register';
        }
        
        return strtolower(str_replace('_', '-', $fileType));
    }
    
    /**
     * Determine the appropriate disk for a file.
     *
     * @param FactoryFile $file
     * @return string
     */
    private function determineDiskForFile(FactoryFile $file): string
    {
        // If path starts with 'public/', it's likely stored in the public disk
        if (str_starts_with($file->file_path, 'public/')) {
            return 'public';
        }
        
        // Check if file is a commercial record, which uses the public disk
        if ($file->isCommercialRegister()) {
            return 'public';
        }
        
        // Default to local disk for greater security
        return 'local';
    }
    
    /**
     * Get the content type based on file extension.
     *
     * @param string $extension
     * @return string
     */
    private function getContentTypeByExtension(string $extension): string
    {
        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
        ];
        
        return $contentTypes[strtolower($extension)] ?? 'application/octet-stream';
    }
    
    /**
     * Check if the file type is allowed by validating extension and mime type.
     * 
     * @param \Illuminate\Http\UploadedFile $file
     * @return bool
     */
    public function isAllowedFileType($file): bool
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $mimeType = $file->getMimeType();
        
        // Check if extension is in our allowed list
        if (!isset($this->allowedFileTypes[$extension])) {
            Log::warning("File upload rejected: Extension not allowed: {$extension}");
            return false;
        }
        
        // Check if mime type matches what we expect for this extension
        if (!in_array($mimeType, $this->allowedFileTypes[$extension])) {
            Log::warning("File upload rejected: MIME type mismatch. Got {$mimeType} for {$extension}");
            return false;
        }
        
        // For images, extra validation to prevent malicious files
        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            $imageInfo = @getimagesize($file->getRealPath());
            if (!$imageInfo) {
                Log::warning("File upload rejected: Invalid image content");
                return false;
            }
        }
        
        // For PDFs, check the header
        if ($extension === 'pdf') {
            $content = file_get_contents($file->getRealPath());
            if (strpos($content, '%PDF-') !== 0) {
                Log::warning("File upload rejected: Invalid PDF header");
                return false;
            }
        }
        
        return true;
    }

    public function getProductImageForView(int $itemId, int $userId): array
    {
        try {
            // Find the shipment item
            $item = ShipmentRequestItem::findOrFail($itemId);
            
            // Log the view request
            Log::info("Product image view requested: Item ID {$itemId} by user {$userId}");
            
            // Check if item has an image
            if (empty($item->product_image)) {
                Log::warning("Product image path is empty for item: {$itemId}");
                return [
                    'success' => false,
                    'message' => 'messages.product_image_not_found',
                    'error_type' => 'product_image_not_found'
                ];
            }
            
            // Try different approaches to locate the file
            $fileExists = false;
            $filePath = null;
            
            // Check if file exists in default storage
            if (Storage::exists($item->product_image)) {
                $filePath = Storage::path($item->product_image);
                $fileExists = true;
                Log::info("File found in default storage at: {$filePath}");
            } 
            // Try with public disk
            else if (Storage::disk('public')->exists($item->product_image)) {
                $filePath = Storage::disk('public')->path($item->product_image);
                $fileExists = true;
                Log::info("File found in public disk at: {$filePath}");
            }
            // Try public path directly if path starts with '/'
            else if (str_starts_with($item->product_image, '/') && file_exists(public_path(ltrim($item->product_image, '/')))) {
                $filePath = public_path(ltrim($item->product_image, '/'));
                $fileExists = true;
                Log::info("File found using public_path at: {$filePath}");
            }
            // Try an alternative approach if path starts with 'storage/'
            else if (str_starts_with($item->product_image, 'storage/') && file_exists(public_path($item->product_image))) {
                $filePath = public_path($item->product_image);
                $fileExists = true;
                Log::info("File found using public_path with storage prefix at: {$filePath}");
            }
            
            if (!$fileExists) {
                Log::warning("Product image file not found in storage: {$item->product_image}");
                return [
                    'success' => false,
                    'message' => 'messages.product_image_file_not_found',
                    'error_type' => 'product_image_file_not_found'
                ];
            }
            
            // Get the content type based on file extension
            $extension = pathinfo($item->product_image, PATHINFO_EXTENSION);
            $contentType = $this->getContentTypeByExtension($extension);
            
            // Return the file information for display - similar format to getDocumentForDownload
            return [
                'success' => true,
                'file_path' => $filePath,
                'content_type' => $contentType,
                'disposition' => 'inline'
            ];
        } catch (Exception $e) {
            Log::error("Error getting product image for view: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'item_id' => $itemId,
                'user_id' => $userId
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.product_image_view_failed',
                'error_type' => 'product_image_view_failed',
                'error' => $e->getMessage()
            ];
        }
    }
    
    
    /**
     * Get a product image for download by item ID.
     *
     * @param int $itemId
     * @return array
     */
    public function getProductImageForDownload(int $itemId, int $userId): array
    {
        try {
            // Find the shipment item
            $item = ShipmentRequestItem::findOrFail($itemId);
            
            // Log the download request
            Log::info("Product image download requested: Item ID {$itemId} by user {$userId}");
            
            // Check if item has an image
            if (empty($item->product_image)) {
                Log::warning("Product image path is empty for item: {$itemId}");
                return [
                    'success' => false,
                    'message' => 'messages.product_image_not_found',
                    'error_type' => 'product_image_not_found'
                ];
            }
            
            // Try different approaches to locate the file
            $fileExists = false;
            $filePath = null;
            
            // Check if file exists in default storage
            if (Storage::exists($item->product_image)) {
                $filePath = Storage::path($item->product_image);
                $fileExists = true;
                Log::info("File found in default storage at: {$filePath}");
            } 
            // Try with public disk
            else if (Storage::disk('public')->exists($item->product_image)) {
                $filePath = Storage::disk('public')->path($item->product_image);
                $fileExists = true;
                Log::info("File found in public disk at: {$filePath}");
            }
            // Try public path directly if path starts with '/'
            else if (str_starts_with($item->product_image, '/') && file_exists(public_path(ltrim($item->product_image, '/')))) {
                $filePath = public_path(ltrim($item->product_image, '/'));
                $fileExists = true;
                Log::info("File found using public_path at: {$filePath}");
            }
            // Try an alternative approach if path starts with 'storage/'
            else if (str_starts_with($item->product_image, 'storage/') && file_exists(public_path($item->product_image))) {
                $filePath = public_path($item->product_image);
                $fileExists = true;
                Log::info("File found using public_path with storage prefix at: {$filePath}");
            }
            
            if (!$fileExists) {
                Log::warning("Product image file not found in storage: {$item->product_image}");
                return [
                    'success' => false,
                    'message' => 'messages.product_image_file_not_found',
                    'error_type' => 'product_image_file_not_found'
                ];
            }
            
            // Get the content type based on file extension
            $extension = pathinfo($item->product_image, PATHINFO_EXTENSION);
            $contentType = $this->getContentTypeByExtension($extension);
            
            // Create a sanitized filename for download
            $sanitizedProductName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $item->product_name);
            $filename = "product_image_{$sanitizedProductName}_{$item->id}.{$extension}";
            
            // Return the file information for download - similar format to getDocumentForDownload
            return [
                'success' => true,
                'file_path' => $filePath,
                'filename' => $filename,
                'content_type' => $contentType,
                'disposition' => 'attachment'
            ];
        } catch (Exception $e) {
            Log::error("Error getting product image for download: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'item_id' => $itemId,
                'user_id' => $userId
            ]);
            
            return [
                'success' => false,
                'message' => 'messages.product_image_download_failed',
                'error_type' => 'product_image_download_failed',
                'error' => $e->getMessage()
            ];
        }
    }
     /**
     * Handle product image view response.
     *
     * @param array $result Result from getProductImageForView
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function handleProductImageViewResponse(array $result)
    {
        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'product_image_view_failed', 'error' => $result['error'] ?? null]
            );
        }
        
        // Return file as inline display with security headers
        return response()->file(
            $result['file_path'],
            [
                'Content-Type' => $result['content_type'],
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff'
            ]
        );
    }
    
    /**
     * Handle product image download response.
     *
     * @param array $result Result from getProductImageForDownload
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function handleProductImageDownloadResponse(array $result)
    {
        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'product_image_download_failed', 'error' => $result['error'] ?? null]
            );
        }
        
        // Return file download response with proper headers
        return response()->download(
            $result['file_path'],
            $result['filename'],
            [
                'Content-Type' => $result['content_type'],
                'Content-Disposition' => 'attachment; filename="' . $result['filename'] . '"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]
        );
    }
    
    /**
     * Handle document view response.
     *
     * @param array $result Result from getDocumentForDownload
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function handleDocumentViewResponse(array $result)
    {
        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'document_view_failed', 'error' => $result['error'] ?? null]
            );
        }
        
        // Return file as inline display with security headers
        return response()->file(
            $result['file_path'],
            [
                'Content-Type' => $result['content_type'],
                'Content-Disposition' => 'inline',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
                'X-Content-Type-Options' => 'nosniff'
            ]
        );
    }
    
    /**
     * Handle document download response.
     *
     * @param array $result Result from getDocumentForDownload
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function handleDocumentDownloadResponse(array $result)
    {
        if (!$result['success']) {
            return ResponseHelper::error(
                $result['message'],
                null,
                ['error_type' => $result['error_type'] ?? 'document_download_failed', 'error' => $result['error'] ?? null]
            );
        }
        
        // Return file download response with proper headers
        return response()->download(
            $result['file_path'],
            $result['filename'],
            [
                'Content-Type' => $result['content_type'],
                'Content-Disposition' => 'attachment; filename="' . $result['filename'] . '"',
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]
        );
    }

    /**
     * Get a factory document for view (decrypt before viewing).
     *
     * @param int $fileId
     * @return array
     */
    public function getDocumentForView(int $fileId): array
    {
        try {
            $file = FactoryFile::findOrFail($fileId);
            $disk = $this->determineDiskForFile($file);
            $extension = pathinfo($file->file_path, PATHINFO_EXTENSION);
            $contentType = $this->getContentTypeByExtension($extension);
            // فك التشفير
            $decrypted = \App\Traits\HasFiles::decryptFile($file->file_path, $disk);
            $tmpPath = sys_get_temp_dir() . '/factory_file_' . $file->id . '_' . uniqid() . '.' . $extension;
            file_put_contents($tmpPath, $decrypted);
            return [
                'success' => true,
                'file_path' => $tmpPath,
                'content_type' => $contentType,
            ];
        } catch (Exception $e) {
            \Log::error("Error viewing document: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'messages.document_view_failed',
                'error_type' => 'document_view_failed',
                'error' => $e->getMessage()
            ];
        }
    }
}