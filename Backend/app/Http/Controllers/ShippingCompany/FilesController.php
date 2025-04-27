<?php

namespace App\Http\Controllers\ShippingCompany;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\ShippingCompany\FileRequest;
use App\Models\ShippingCompany;
use App\Models\ShippingCompanyFile;
use App\Services\ShippingCompany\FileService;

class FilesController extends Controller
{
    public function __construct(protected FileService $fileService) {
    }

    public function upload(FileRequest $request)
    {
        $companyId = auth()->user()->loadMissing('shippingCompany')->id;
        $record = $this->fileService->uploadFile($request->file('file') ,$companyId);
        
        return ResponseHelper::success(data : $record);
    }

    public function getFiles()
    {
        $companyId = auth()->user()->shippingCompany->id;
        $shippingCompany = auth()->user()->shippingCompany;
        $files = ShippingCompanyFile::where('shipping_company_id', $companyId)->get();
        $result = $files->map(function ($file) {
            $decryptedContent = ShippingCompany::decryptFile($file->file_path);
        return [
            'id' => $file->id,
            'file_type' => $file->file_type,
            'file_name' => basename($file->file_path),
            'file_extension' => pathinfo($file->file_path, PATHINFO_EXTENSION),
            'content' => base64_encode($decryptedContent), // or raw string for plain files
        ];
    });

    return ResponseHelper::success(data: $result);
    }

    public function farah(){
        return 'farah';
    }
}
