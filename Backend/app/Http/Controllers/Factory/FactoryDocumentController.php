<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryDocumentService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;

class FactoryDocumentController extends Controller
{
    protected $documentService;
    
    /**
     * Create a new controller instance.
     *
     * @param FactoryDocumentService $documentService
     */
    public function __construct(FactoryDocumentService $documentService)
    {
        $this->documentService = $documentService;
    }
    
    /**
     * Download a factory document.
     *
     * @param string|int $fileId
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function downloadDocument($fileId, Request $request)
    {
        try {
            // Ensure fileId is an integer
            $fileId = (int) $fileId;
            
            $result = $this->documentService->getDocumentForDownload($fileId);
            
            // If success is false, return error response
            if (!$result['success']) {
                return ResponseHelper::error(
                    message: $result['message'] ?? 'Failed to download document',
                    data: isset($result['error']) ? ['error' => $result['error']] : null
                );
            }
            
            // If we got here, we have a valid file to download
            $filePath = $result['file_path'];
            $filename = $result['filename'];
            $contentType = $result['content_type'];
            
            // Return file download response with proper headers
            return response()->download(
                $filePath,
                $filename,
                [
                    'Content-Type' => $contentType,
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"'
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في تحميل الملف',
                'Failed to download document',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload a factory document.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadDocument(Request $request)
    {
        try {
            // Validate request
            $validated = $request->validate([
                'file' => 'required|file|max:10240', // 10MB max
                'file_type' => 'required|string|in:commercial_record,license,certificate,other',
            ]);
            
            $user = Auth::guard('factory')->user();
            
            $result = $this->documentService->uploadDocument(
                $user->id,
                $validated['file_type'],
                $request->file('file')
            );
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    message: $result['message'],
                    data: isset($result['error']) ? ['error' => $result['error']] : null
                );
            }
            
            return ResponseHelper::success(
                message: $result['message'],
                data: ['file' => $result['file']]
            );
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في رفع الملف',
                'Failed to upload document',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Delete a factory document.
     *
     * @param string|int $fileId
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteDocument($fileId, Request $request)
    {
        try {
            // Ensure fileId is an integer
            $fileId = (int) $fileId;
            
            $result = $this->documentService->deleteDocument($fileId);
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    message: $result['message'],
                    data: isset($result['error']) ? ['error' => $result['error']] : null
                );
            }
            
            return ResponseHelper::success($result['message']);
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في حذف الملف',
                'Failed to delete document',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * View a factory document (stream response).
     *
     * @param string|int $fileId
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function viewDocument($fileId, Request $request)
    {
        try {
            // Ensure fileId is an integer
            $fileId = (int) $fileId;
            
            $result = $this->documentService->getDocumentForDownload($fileId);
            
            // If success is false, return error response
            if (!$result['success']) {
                return ResponseHelper::error(
                    message: $result['message'] ?? 'Failed to view document',
                    data: isset($result['error']) ? ['error' => $result['error']] : null
                );
            }
            
            // If we got here, we have a valid file to stream
            $filePath = $result['file_path'];
            $contentType = $result['content_type'];
            
            // Return file as inline display
            return response()->file(
                $filePath,
                [
                    'Content-Type' => $contentType,
                    'Content-Disposition' => 'inline'
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::localizedError(
                'فشل في عرض الملف',
                'Failed to view document',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
}