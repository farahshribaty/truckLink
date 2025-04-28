<?php

namespace App\Services\ShippingCompany;

use App\Models\ShippingCompanyFile;
use App\Traits\HasFiles;

class FileService{

    use HasFiles;

    public function uploadFile($file , $fileType , int $companyId): ShippingCompanyFile
    {
        $path = $this->storeEncryptedFile($file, 'shipping_files');
        return ShippingCompanyFile::create([
            'shipping_company_id' => $companyId,
            'file_type' => $fileType,
            'file_path' => $path,
        ]);
    }

}