<?php

namespace App\Services\Factory;

use App\Models\FactoryFile;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Exception;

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
            $filename = $file->file_type . '_' . $file->factory_user_id . '.' . $extension;
            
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
        
        // Check if file_type is commercial_record, which seems to use the public disk
        if ($file->file_type === 'commercial_record') {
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
    
    /**
     * Upload a factory document.
     *
     * @param int $factoryUserId
     * @param string $fileType
     * @param \Illuminate\Http\UploadedFile $file
     * @return JsonResponse
     */
    public function uploadDocument(int $factoryUserId, string $fileType, $file): JsonResponse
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
            
            // Create a sanitized file name with randomness for security
            $extension = $file->getClientOriginalExtension();
            $safeFilename = time() . '_' . Str::random(10) . '.' . $extension;
            
            // Create a unique path
            $path = 'factory_files/' . $factoryUserId . '/' . $fileType;
            
            // Choose the appropriate disk (use local disk for most files for security)
            $disk = $fileType === 'commercial_record' ? 'public' : 'local';
            
            // Store the file
            $filePath = $file->storeAs($path, $safeFilename, $disk);
            
            if (!$filePath) {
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
                'file_path' => $filePath,
                'uploaded_at' => now(),
            ]);
            
            // Log successful upload
            Log::info("Document uploaded successfully. ID: {$fileRecord->id}, Path: {$filePath}, Type: {$fileType}");
            
            return ResponseHelper::success(
                'messages.document_uploaded',
                $fileRecord
            );
        } catch (Exception $e) {
            Log::error("Error uploading document: " . $e->getMessage());
            
            return ResponseHelper::error(
                'messages.document_upload_failed',
                null,
                ['error_type' => 'document_upload_failed', 'error' => $e->getMessage()]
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
            Log::info("Document deleted: ID {$fileId}, Path: {$file->file_path}, User: {$file->factory_user_id}");
            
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
}