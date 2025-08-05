<?php

namespace App\Http\Requests;

use App\Enums\ComplaintStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateComplaintStatusRequest extends FormRequest
{
  
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(array_column(ComplaintStatus::cases(), 'value'))],
        ];
    }
}
