<?php

namespace App\Services\Factory;

use App\Models\FactoryFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Exception;

class FactoryDocumentService
{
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
                        'message' => __('messages.document_not_found')
                    ];
                }
            }
            
            // Get the file path
            $filePath = Storage::disk($disk)->path($file->file_path);
            
            // Log file details for debugging
            Log::info("Document found. File ID: {$fileId}, Path: {$filePath}, Disk: {$disk}");
            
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
                'message' => __('messages.document_download_failed'),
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
        
        // Default to local disk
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
     * Upload a factory document.
     *
     * @param int $factoryUserId
     * @param string $fileType
     * @param \Illuminate\Http\UploadedFile $file
     * @return array
     */
    public function uploadDocument(int $factoryUserId, string $fileType, $file): array
    {
        try {
            // Validate file
            if (!$file->isValid()) {
                return [
                    'success' => false,
                    'message' => __('messages.document_invalid')
                ];
            }
            
            // Create a sanitized file name
            $extension = $file->getClientOriginalExtension();
            $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $originalName);
            
            // Create a unique path
            $path = 'factory_files/' . $factoryUserId . '/' . $fileType;
            $filename = $safeFilename . '_' . time() . '.' . $extension;
            
            // Choose the appropriate disk
            $disk = $fileType === 'commercial_record' ? 'public' : 'local';
            
            // Store the file
            $filePath = $file->storeAs($path, $filename, $disk);
            
            if (!$filePath) {
                return [
                    'success' => false,
                    'message' => __('messages.document_storage_failed')
                ];
            }
            
            // Create record in database
            $fileRecord = FactoryFile::create([
                'factory_user_id' => $factoryUserId,
                'file_type' => $fileType,
                'file_path' => $filePath,
                'uploaded_at' => now(),
            ]);
            
            // Log successful upload
            Log::info("Document uploaded successfully. ID: {$fileRecord->id}, Path: {$filePath}, Disk: {$disk}");
            
            return [
                'success' => true,
                'message' => __('messages.document_uploaded'),
                'file' => $fileRecord
            ];
        } catch (Exception $e) {
            Log::error("Error uploading document: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.document_upload_failed'),
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Delete a factory document.
     *
     * @param int $fileId
     * @return array
     */
    public function deleteDocument(int $fileId): array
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
            
            // Delete record from database
            $file->delete();
            
            return [
                'success' => true,
                'message' => __('messages.document_deleted')
            ];
        } catch (Exception $e) {
            Log::error("Error deleting document: " . $e->getMessage());
            
            return [
                'success' => false,
                'message' => __('messages.document_deletion_failed'),
                'error' => $e->getMessage()
            ];
        }
    }
}