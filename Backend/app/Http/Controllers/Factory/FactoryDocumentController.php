<?php

namespace App\Http\Controllers\Factory;

use App\Http\Controllers\Controller;
use App\Services\Factory\FactoryDocumentService;
use App\Helpers\ResponseHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Exception;
use App\Http\Requests\Factory\UploadDocumentRequest;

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
            $result = $this->documentService->getDocumentForDownload($fileId);
            
            // If success is false, return error response
            if (!$result['success']) {
                return ResponseHelper::error(
                    'messages.document_download_failed',
                    isset($result['error']) ? ['error' => $result['error']] : null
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
            return ResponseHelper::error(
                'messages.document_download_failed',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload a factory document.
     *
     * @param UploadDocumentRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadDocument(UploadDocumentRequest $request)
    {
        try {
            $validated = $request->validated();
            $user = Auth::guard('factory')->user();
            
            $result = $this->documentService->uploadDocument(
                $user->id,
                $validated['file_type'],
                $request->file('file')
            );
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    'messages.document_upload_failed',
                    isset($result['error']) ? ['error' => $result['error']] : null
                );
            }
            
            return ResponseHelper::success(
                'messages.document_uploaded',
                ['file' => $result['file']]
            );
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.document_upload_failed',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Delete a factory document.
     *
     * @param int $fileId
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteDocument(int $fileId)
    {
        try {
            $result = $this->documentService->deleteDocument($fileId);
            
            if (!$result['success']) {
                return ResponseHelper::error(
                    'messages.document_deletion_failed',
                    isset($result['error']) ? ['error' => $result['error']] : null
                );
            }
            
            return ResponseHelper::success('messages.document_deleted');
        } catch (Exception $e) {
            return ResponseHelper::error(
                'messages.document_deletion_failed',
                null,
                ['error' => $e->getMessage()]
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
            $result = $this->documentService->getDocumentForDownload($fileId);
            
            // If success is false, return error response
            if (!$result['success']) {
                return ResponseHelper::error(
                    'messages.document_view_failed',
                    isset($result['error']) ? ['error' => $result['error']] : null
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
            return ResponseHelper::error(
                'messages.document_view_failed',
                null,
                ['error' => $e->getMessage()]
            );
        }
    }
}