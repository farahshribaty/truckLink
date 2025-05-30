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
}
