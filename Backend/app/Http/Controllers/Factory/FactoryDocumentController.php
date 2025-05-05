<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryDocumentService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;
use App\Models\FactoryFile;
use Illuminate\Support\Facades\Log;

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
     * @param int $fileId
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function downloadDocument(int $fileId)
    {
        try {
            // Check authorization
            $file = FactoryFile::findOrFail($fileId);
            
            // Simple authorization check
            $user = Auth::guard('factory')->user();
            if (!$this->canAccessFile($user, $file)) {
                return ResponseHelper::error(
                    'messages.document_access_denied', 
                    null, 
                    ['error_type' => 'document_access_denied'], 
                    403
                );
            }
            
            // Log the download
            Log::info("Document download requested: {$fileId} by user {$user->id}");
            
            $result = $this->documentService->getDocumentForDownload($fileId);
            
            // If success is false, return error response
            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type'] ?? 'document_download_failed', 'error' => $result['error'] ?? null]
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
                    'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0'
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.document_download_failed',
                null,
                ['error_type' => 'document_download_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload a factory document.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadDocument(Request $request): JsonResponse
    {
        try {
            // Validate request
            $validated = $request->validate([
                'file' => 'required|file|max:10240', // 10MB max
                'file_type' => 'required|string|in:commercial_record,license,certificate,other',
            ]);
            
            $user = Auth::guard('factory')->user();
            
            // Check file content security
            if (!$this->documentService->isAllowedFileType($request->file('file'))) {
                return ResponseHelper::error(
                    'messages.document_invalid_type',
                    null,
                    ['error_type' => 'document_invalid_type']
                );
            }
            
            // The service now returns JsonResponse directly
            return $this->documentService->uploadDocument(
                $user->id,
                $validated['file_type'],
                $request->file('file')
            );
        } catch (Exception $e) {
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
            // Check authorization
            $file = FactoryFile::findOrFail($fileId);
            
            // Strict authorization for delete - only owner can delete
            $user = Auth::guard('factory')->user();
            if ($file->factory_user_id != $user->id && !$user->is_admin) {
                return ResponseHelper::error(
                    'messages.document_delete_denied', 
                    null, 
                    ['error_type' => 'document_delete_denied'], 
                    403
                );
            }
            
            // Log the deletion
            Log::info("Document deletion requested: {$fileId} by user {$user->id}");
            
            // The service now returns JsonResponse directly
            return $this->documentService->deleteDocument($fileId);
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.document_deletion_failed',
                null,
                ['error_type' => 'document_deletion_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * View a factory document (stream response).
     *
     * @param int $fileId
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function viewDocument(int $fileId)
    {
        try {
            // Check authorization
            $file = FactoryFile::findOrFail($fileId);
            
            // Simple authorization check
            $user = Auth::guard('factory')->user();
            if (!$this->canAccessFile($user, $file)) {
                return ResponseHelper::error(
                    'messages.document_access_denied', 
                    null, 
                    ['error_type' => 'document_access_denied'], 
                    403
                );
            }
            
            // Log the view
            Log::info("Document view requested: {$fileId} by user {$user->id}");
            
            $result = $this->documentService->getDocumentForDownload($fileId);
            
            // If success is false, return error response
            if (!$result['success']) {
                return ResponseHelper::error(
                    $result['message'],
                    null,
                    ['error_type' => $result['error_type'] ?? 'document_view_failed', 'error' => $result['error'] ?? null]
                );
            }
            
            // If we got here, we have a valid file to stream
            $filePath = $result['file_path'];
            $contentType = $result['content_type'];
            
            // Return file as inline display with security headers
            return response()->file(
                $filePath,
                [
                    'Content-Type' => $contentType,
                    'Content-Disposition' => 'inline',
                    'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                    'Pragma' => 'no-cache',
                    'Expires' => '0',
                    'X-Content-Type-Options' => 'nosniff'
                ]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.document_view_failed',
                null,
                ['error_type' => 'document_view_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Check if a user can access a file.
     *
     * @param \App\Models\FactoryUser $user
     * @param \App\Models\FactoryFile $file
     * @return bool
     */
    protected function canAccessFile($user, $file)
    {
        // User can access if:
        // 1. User owns the file
        if ($file->factory_user_id == $user->id) {
            return true;
        }
        
        // 2. User belongs to the same factory as the file owner
        $fileOwner = $file->factoryUser;
        if ($fileOwner && $user->factory_id == $fileOwner->factory_id) {
            return true;
        }
        
        return false;
    }
}