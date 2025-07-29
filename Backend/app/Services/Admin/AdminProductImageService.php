<?php

namespace App\Services\Admin;

use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Models\ShipmentRequestItem;
use App\Helpers\ResponseHelper;

class AdminProductImageService
{
    /**
     * Get product image for view by admin.
     * Returns ['success'=>true, 'file_path'=>..., 'content_type'=>...] or ['success'=>false, ...]
     */
    public function getProductImageForView(int $itemId): array
    {
        try {
            $item = ShipmentRequestItem::findOrFail($itemId);
            
            Log::info("Admin product image view requested: Item ID {$itemId}", [
                'item_id' => $itemId,
                'product_name' => $item->product_name,
                'has_product_image' => !empty($item->product_image),
                'product_image_path' => $item->product_image
            ]);
            
            if (empty($item->product_image)) {
                Log::warning("Product image path is empty for item: {$itemId}");
                return [
                    'success' => false,
                    'message' => 'messages.product_image_not_found',
                    'error_type' => 'product_image_not_found'
                ];
            }
            
            // Check if it's a URL (external image)
            if (filter_var($item->product_image, FILTER_VALIDATE_URL)) {
                Log::info("Product image is an external URL: {$item->product_image}");
                return [
                    'success' => true,
                    'file_path' => $item->product_image,
                    'content_type' => 'image/jpeg',
                    'disposition' => 'inline',
                    'is_external_url' => true
                ];
            }
            
            $fileExists = false;
            $filePath = null;
            
            if (Storage::exists($item->product_image)) {
                $filePath = Storage::path($item->product_image);
                $fileExists = true;
                Log::info("File found in default storage at: {$filePath}");
            } 
            else if (Storage::disk('public')->exists($item->product_image)) {
                $filePath = Storage::disk('public')->path($item->product_image);
                $fileExists = true;
                Log::info("File found in public disk at: {$filePath}");
            }
            else if (str_starts_with($item->product_image, '/') && file_exists(public_path(ltrim($item->product_image, '/')))) {
                $filePath = public_path(ltrim($item->product_image, '/'));
                $fileExists = true;
                Log::info("File found using public_path at: {$filePath}");
            }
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
            
            $extension = pathinfo($item->product_image, PATHINFO_EXTENSION);
            $contentType = $this->getContentTypeByExtension($extension);
            
            return [
                'success' => true,
                'file_path' => $filePath,
                'content_type' => $contentType,
                'disposition' => 'inline'
            ];
        } catch (Exception $e) {
            Log::error("Error getting product image for view: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'item_id' => $itemId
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
     * Get product image for download by admin.
     * Returns ['success'=>true, 'file_path'=>..., 'filename'=>..., 'content_type'=>...] or ['success'=>false, ...]
     */
    public function getProductImageForDownload(int $itemId): array
    {
        try {
            $item = ShipmentRequestItem::findOrFail($itemId);
            
            Log::info("Admin product image download requested: Item ID {$itemId}");
            
            if (empty($item->product_image)) {
                Log::warning("Product image path is empty for item: {$itemId}");
                return [
                    'success' => false,
                    'message' => 'messages.product_image_not_found',
                    'error_type' => 'product_image_not_found'
                ];
            }
            
            // Check if it's a URL (external image)
            if (filter_var($item->product_image, FILTER_VALIDATE_URL)) {
                Log::info("Product image is an external URL for download: {$item->product_image}");
                return [
                    'success' => true,
                    'file_path' => $item->product_image,
                    'content_type' => 'image/jpeg',
                    'disposition' => 'attachment',
                    'is_external_url' => true
                ];
            }
            
            $fileExists = false;
            $filePath = null;
            
            if (Storage::exists($item->product_image)) {
                $filePath = Storage::path($item->product_image);
                $fileExists = true;
                Log::info("File found in default storage at: {$filePath}");
            } 
            else if (Storage::disk('public')->exists($item->product_image)) {
                $filePath = Storage::disk('public')->path($item->product_image);
                $fileExists = true;
                Log::info("File found in public disk at: {$filePath}");
            }
            else if (str_starts_with($item->product_image, '/') && file_exists(public_path(ltrim($item->product_image, '/')))) {
                $filePath = public_path(ltrim($item->product_image, '/'));
                $fileExists = true;
                Log::info("File found using public_path at: {$filePath}");
            }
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
            
            $extension = pathinfo($item->product_image, PATHINFO_EXTENSION);
            $contentType = $this->getContentTypeByExtension($extension);
            
            $sanitizedProductName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $item->product_name);
            $filename = "product_image_{$sanitizedProductName}_{$item->id}.{$extension}";
            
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
                'item_id' => $itemId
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
        
        // Handle external URLs
        if (isset($result['is_external_url']) && $result['is_external_url']) {
            return redirect($result['file_path']);
        }
        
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
        
        // Handle external URLs
        if (isset($result['is_external_url']) && $result['is_external_url']) {
            return redirect($result['file_path']);
        }
        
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
     * Get content type by file extension.
     */
    private function getContentTypeByExtension(string $extension): string
    {
        return match(strtolower($extension)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            default => 'application/octet-stream',
        };
    }


} 