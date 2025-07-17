<?php

namespace App\Http\Resources\Factory;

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
            'file_path' => $this->file_path,
            'uploaded_at' => $this->uploaded_at,
            'file_url' => url('storage/' . $this->file_path),
        ];
    }
}