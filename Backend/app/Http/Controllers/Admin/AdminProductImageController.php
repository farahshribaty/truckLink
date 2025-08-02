<?php

namespace App\Http\Controllers\Admin;

use Exception;
use Illuminate\Support\Facades\Log;
use App\Helpers\ResponseHelper;
use App\Services\Admin\AdminProductImageService;

class AdminProductImageController
{
    public function __construct(protected AdminProductImageService $productImageService) {}

    /**
     * View a product image.
     *
     * @param int $itemId
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function viewProductImage(int $itemId)
    {
        try {
            // Get product image view result from service
            $result = $this->productImageService->getProductImageForView($itemId);
            
            // Let service handle the response
            return $this->productImageService->handleProductImageViewResponse($result);
            
        } catch (Exception $e) {
            Log::error("Error in admin viewProductImage controller: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.product_image_view_failed',
                null,
                ['error_type' => 'product_image_view_failed', 'error' => $e->getMessage()]
            );
        }
    }

    /**
     * Download a product image.
     *
     * @param int $itemId
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function downloadProductImage(int $itemId)
    {
        try {
            // Get product image download result from service
            $result = $this->productImageService->getProductImageForDownload($itemId);
            
            // Let service handle the response
            return $this->productImageService->handleProductImageDownloadResponse($result);
            
        } catch (Exception $e) {
            Log::error("Error in admin downloadProductImage controller: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.product_image_download_failed',
                null,
                ['error_type' => 'product_image_download_failed', 'error' => $e->getMessage()]
            );
        }
    }
} 