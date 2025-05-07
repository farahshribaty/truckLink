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
use App\Enums\FileType;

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
     * Upload a factory document.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadDocument(Request $request): JsonResponse
    {
        try {
            // Validate request using FileType enum values
            $request->validate([
                'file' => 'required|file|max:10240', // 10MB max
                'file_type' => [
                    'required',
                    'integer',
                    'in:' . implode(',', array_map(fn($type) => $type->value, FileType::cases()))
                ],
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
            
            // Pass to service for handling
            return $this->documentService->uploadDocument(
                $user->id,
                (int)$request->input('file_type'),
                $request->file('file')
            );
        } catch (Exception $e) {
            Log::error("Error in uploadDocument controller: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_upload_failed',
                null,
                ['error_type' => 'document_upload_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Upload a commercial record specifically.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function uploadCommercialRecord(Request $request): JsonResponse
    {
        try {
            // Validate request
            $request->validate([
                'file' => 'required|file|max:10240', // 10MB max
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
            
            // Use Commercial Register enum value
            return $this->documentService->uploadDocument(
                $user->id,
                FileType::Commercial_Register->value,
                $request->file('file')
            );
        } catch (Exception $e) {
            Log::error("Error in uploadCommercialRecord controller: " . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.commercial_record_upload_failed',
                null,
                ['error_type' => 'document_upload_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * List all documents for the current user.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function listDocuments(Request $request): JsonResponse
    {
        try {
            $user = Auth::guard('factory')->user();
            $perPage = $request->input('per_page', 15);
            $fileType = $request->input('file_type', null);
            
            $query = FactoryFile::forUser($user->id);
            
            // Filter by file type if provided
            if ($fileType !== null) {
                // Handle both enum values and legacy string values
                if (is_numeric($fileType)) {
                    $query->where('file_type', (int)$fileType);
                } else if ($fileType === 'commercial_record') {
                    $query->commercialRegister();
                } else {
                    $query->where('file_type', $fileType);
                }
            }
            
            // Order by upload date, newest first
            $query->orderBy('uploaded_at', 'desc');
            
            // Paginate results
            $documents = $query->paginate($perPage);
            
            return ResponseHelper::success(
                'messages.documents_fetched_successfully',
                [
                    'documents' => $documents,
                    'total' => $documents->total(),
                    'per_page' => $documents->perPage(),
                    'current_page' => $documents->currentPage(),
                    'last_page' => $documents->lastPage(),
                ]
            );
        } catch (Exception $e) {
            Log::error("Error listing documents: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_fetch_failed',
                null,
                ['error_type' => 'document_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get a specific document by ID.
     *
     * @param int $fileId
     * @return JsonResponse
     */
    public function getDocument(int $fileId): JsonResponse
    {
        try {
            $user = Auth::guard('factory')->user();
            $document = FactoryFile::findOrFail($fileId);
            
            // Check if user can access this document
            if (!$this->canAccessFile($user, $document)) {
                return ResponseHelper::error(
                    'messages.document_access_denied',
                    null,
                    ['error_type' => 'document_access_denied'],
                    403
                );
            }
            
            return ResponseHelper::success(
                'messages.document_fetched_successfully',
                ['document' => $document]
            );
        } catch (Exception $e) {
            Log::error("Error fetching document: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_fetch_failed',
                null,
                ['error_type' => 'document_fetch_failed', 'error' => $e->getMessage()]
            );
        }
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
            Log::error("Error downloading document: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_download_failed',
                null,
                ['error_type' => 'document_download_failed', 'error' => $e->getMessage()]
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
            
            // For Commercial Register, check if factory activation needs to be reverted
            if ($file->isCommercialRegister() && $user->factory) {
                // Check if this is the only commercial register for this user
                $commercialRegisters = FactoryFile::commercialRegister()
                    ->forUser($user->id)
                    ->where('id', '!=', $fileId)
                    ->count();
                
                if ($commercialRegisters === 0) {
                    // This is the only commercial register - deactivate factory
                    $user->factory->active_status = false;
                    $user->factory->save();
                    
                    Log::info("Factory deactivated after deleting last commercial record. Factory ID: {$user->factory->id}");
                }
            }
            
            // The service handles the actual deletion
            return $this->documentService->deleteDocument($fileId);
        } catch (Exception $e) {
            Log::error("Error deleting document: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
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
            Log::error("Error viewing document: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'file_id' => $fileId,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_view_failed',
                null,
                ['error_type' => 'document_view_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get all commercial register documents for the current user.
     *
     * @return JsonResponse
     */
    public function getCommercialRegister(): JsonResponse
    {
        try {
            $user = Auth::guard('factory')->user();
            
            // Get all commercial register documents for this user
            $documents = FactoryFile::commercialRegister()
                ->forUser($user->id)
                ->orderBy('uploaded_at', 'desc')
                ->get();
            
            return ResponseHelper::success(
                'messages.commercial_register_fetched',
                ['documents' => $documents]
            );
        } catch (Exception $e) {
            Log::error("Error fetching commercial register: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.commercial_register_fetch_failed',
                null,
                ['error_type' => 'document_fetch_failed', 'error' => $e->getMessage()]
            );
        }
    }
    
    /**
     * Get documents by file type.
     *
     * @param Request $request
     * @param int $fileType
     * @return JsonResponse
     */
    public function getDocumentsByType(Request $request, int $fileType): JsonResponse
    {
        try {
            $user = Auth::guard('factory')->user();
            $perPage = $request->input('per_page', 15);
            
            // Validate file type enum value
            try {
                $fileTypeEnum = FileType::from($fileType);
            } catch (\ValueError $e) {
                return ResponseHelper::error(
                    'messages.invalid_file_type',
                    null,
                    ['error_type' => 'invalid_file_type'],
                    400
                );
            }
            
            // Get all documents of specified type
            $query = FactoryFile::where('file_type', $fileType)
                ->forUser($user->id)
                ->orderBy('uploaded_at', 'desc');
                
            $documents = $query->paginate($perPage);
            
            return ResponseHelper::success(
                'messages.documents_fetched_successfully',
                [
                    'file_type' => $fileType,
                    'file_type_label' => $fileTypeEnum->label(),
                    'documents' => $documents,
                    'total' => $documents->total(),
                    'per_page' => $documents->perPage(),
                    'current_page' => $documents->currentPage(),
                    'last_page' => $documents->lastPage(),
                ]
            );
        } catch (Exception $e) {
            Log::error("Error fetching documents by type: " . $e->getMessage(), [
                'user_id' => Auth::guard('factory')->id(),
                'file_type' => $fileType,
                'trace' => $e->getTraceAsString()
            ]);
            
            return ResponseHelper::error(
                'messages.document_fetch_failed',
                null,
                ['error_type' => 'document_fetch_failed', 'error' => $e->getMessage()]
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
    protected function canAccessFile($user, $file): bool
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
        
        // 3. User is a super admin (if applicable)
        if ($user->is_admin && $user->is_super_admin) {
            return true;
        }
        
        return false;
    }
}