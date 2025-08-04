<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ComplaintTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->getLocalizedName(),
        ];
    }

    public function getLocalizedName(){
        $locale = app()->getLocale();

        return match ($locale) {
            'ar' => $this->name_ar,
            default => $this->name_en,
        };
    }
}
