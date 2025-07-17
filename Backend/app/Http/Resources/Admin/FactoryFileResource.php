<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Enums\FileType;

class FactoryFileResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'factory_user_id' => $this->factory_user_id,
            'file_type' => $this->file_type,
            'file_type_label' => FileType::getLabel((int)$this->file_type),
            'file_name' => $this->file_name ?? basename($this->file_path),
            'file_path' => $this->file_path,
            'mime_type' => $this->mime_type ?? 'application/octet-stream',
            'file_size' => $this->file_size ?? 0,
            'uploaded_at' => $this->uploaded_at->format('Y-m-d H:m:s'),

        ];
    }
}