<?php

namespace App\Services\ShippingCompany;

use App\Enums\FileType;
use App\Enums\RequestStatus;
use App\Models\ShippingCompany;
use App\Models\ShippingCompanyFile;
use App\Models\VerificationRequest;
use App\Traits\HasFiles;
use Illuminate\Support\Facades\URL;

class DocumentService
{
    use HasFiles;

    public function getAll($company)
    {
        return $company->files()->get()->map(function ($file) {
            $decrypted = $this->decryptFile($file->file_path);
            $base64 = base64_encode($decrypted);
        
            return [
                'id' => $file->id,
                'type' => $file->file_type,
                'type_text' => FileType::getLabel($file->file_type),
                'path' => $file->file_path,
                'download_url' => URL::route('shipping.documents.download', $file->id),
                'created_at' => $file->created_at->diffForHumans(),
                ];
            });
    }

    public function getOne(ShippingCompany $company)
    {
        $file = $company->files()->latest()->first();

        if (!$file) {
            throw new \Exception('No files found.');
        }

        return [
            'id' => $file->id,
            'type' => $file->file_type,
            'mime_type' => $file->mime_type,
            'decrypted_content' => $this->decryptFile($file->file_path),
            'created_at' => $file->created_at->diffForHumans(),
        ];
    }

    public function makeUpdateRequest(ShippingCompany $company)
    {
        // Check if there's already a pending request
        $exists = VerificationRequest::where('company_id', $company->id)
            ->where('is_update', true)
            ->where('status', RequestStatus::Pending->value)
            ->exists();

        if ($exists) {
            throw new \Exception('You already have a pending update request.');
        }

        return VerificationRequest::create([
            'company_id' => $company->id,
            'status' => RequestStatus::Pending->value,
            'submitted_at' => now(),
            'is_update' => true,
        ]);
    }

    public function makeDeleteRequest(ShippingCompany $company)
    {
        // Check if there's already a pending delete request
        $exists = VerificationRequest::where('company_id', $company->id)
            ->where('is_update', false)
            ->where('status', RequestStatus::Pending->value)
            ->exists();

        if ($exists) {
            throw new \Exception('You already have a pending delete request.');
        }

        return VerificationRequest::create([
            'company_id' => $company->id,
            'status' => RequestStatus::Pending->value,
            'submitted_at' => now(),
            'is_update' => false,
        ]);
    }

    /**
     * Decrypt a file and save it temporarily for viewing.
     * Returns ['success'=>true, 'file_path'=>..., 'content_type'=>...]
     */
    public function getDocumentForView($fileId)
    {
        $file = ShippingCompanyFile::findOrFail($fileId);
        $extension = $file->file_extension ?? pathinfo($file->file_path, PATHINFO_EXTENSION);
        $mime = $file->mime_type ?? $this->getContentTypeByExtension($extension);
        $decrypted = $this->decryptFile($file->file_path);
        $tmpPath = sys_get_temp_dir() . '/shipping_company_file_' . $file->id . '_' . uniqid() . '.' . $extension;
        file_put_contents($tmpPath, $decrypted);
        return [
            'success' => true,
            'file_path' => $tmpPath,
            'content_type' => $mime,
        ];
    }

    private function getContentTypeByExtension($extension)
    {
        $contentTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
        ];
        return $contentTypes[strtolower($extension)] ?? 'application/octet-stream';
    }
}