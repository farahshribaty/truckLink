<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'file_name' => $this->file_name,
            'file_path' => $this->file_path,
            'mime_type' => $this->mime_type,
            'file_size' => $this->file_size,
            'uploaded_at' => $this->uploaded_at->toIso8601String(),
      
            
            // URLs for download and view
            'download_url' => route('admin.factory.document.download', $this->id),
            'view_url' => route('admin.factory.document.view', $this->id),
        ];
    }
}