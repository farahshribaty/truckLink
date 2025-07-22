<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Models\ShippingCompanyFile;
use App\Services\ShippingCompany\DocumentService;
use App\Traits\HasFiles;

class DocumentController extends Controller
{
    use HasFiles;
    public function __construct(protected DocumentService $documentService) {}

    public function index()
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $documents = $this->documentService->getAll($company);
            return ResponseHelper::success('messages.' , $documents);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , errors: $e->getMessage());
        }
    }

    public function show()
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $documents = $this->documentService->getOne($company);
            return ResponseHelper::success('messages.' , $documents);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , errors: $e->getMessage());
        }
    }

    public function updateRequest()
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $documents = $this->documentService->makeupdateRequest($company);
            return ResponseHelper::success('messages.' , $documents);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , errors: $e->getMessage());
        }
    }

    public function deleteRequest()
    {
        try {
            $company = auth('shipping')->user()->shippingCompany;
            $documents = $this->documentService->makeDeleteRequest($company);
            return ResponseHelper::success('messages.' , $documents);
        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error' , errors: $e->getMessage());
        }
    }

    public function download(ShippingCompanyFile $file)
    {
        $decrypted = $this->decryptFile($file->file_path);
        $mime = $file->mime_type ?? 'application/octet-stream';

        return response($decrypted)
            ->header('Content-Type', $mime)
            ->header('Content-Disposition', 'attachment; filename="document.'.$file->extension.'"');
    }

    public function viewDocument($id)
    {
        $file = ShippingCompanyFile::findOrFail($id);
        $user = auth('shipping')->user();
        // Ensure the user belongs to the same company
        if ($file->shipping_company_id !== $user->shippingCompany->id) {
            return ResponseHelper::error('messages.document_access_denied', null, ['error_type' => 'document_access_denied'], 403);
        }
        $result = $this->documentService->getDocumentForView($id);
        if (!$result['success']) {
            return ResponseHelper::error('messages.document_view_failed', null, ['error_type' => 'document_view_failed']);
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

    public function viewProductImage($itemId)
    {
        $user = auth('shipping')->user();
        $companyId = $user->shippingCompany->id;
        $result = $this->documentService->getProductImageForView($itemId, $companyId);
        if (!$result['success']) {
            return ResponseHelper::error($result['message'] ?? 'messages.product_image_view_failed', null, ['error_type' => $result['error_type'] ?? 'product_image_view_failed'], 403);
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
}
