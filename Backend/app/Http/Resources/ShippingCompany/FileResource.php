<?php

namespace App\Http\Resources\ShippingCompany;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Enums\FileType;

class FileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipping_company_id' => $this->shipping_company_id,
            'file_type' => $this->file_type,
            'file_type_label' => FileType::getLabel((int)$this->file_type),
            'file_path' => $this->file_path,
            'uploaded_at' => $this->uploaded_at,
            'file_url' => url('storage/' . $this->file_path),
        ];
    }
}
