<?php

namespace App\Http\Requests\ShippingCompany;

use App\Helpers\ResponseHelper;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class BranchRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->isUpdateRoute()) {
            return [
                'shipping_company_id' => ['prohibited'],
                'city_id' => ['required', 'exists:cities,id'],
                'location' => ['required', 'string', 'max:255'],
                'phone' => ['required', 'string', 'max:20'],
                'is_main' => ['sometimes', 'boolean'],
                'opening_time' => ['nullable', 'date_format:H:i'],
                'closing_time' => ['nullable', 'date_format:H:i', 'after:opening_time'],
            ];
        }

        return [
            'branches' => ['required', 'array'],
            'branches.*.shipping_company_id' => ['prohibited'],
            'branches.*.city_id' => ['required', 'exists:cities,id'],
            'branches.*.location' => ['required', 'string', 'max:255'],
            'branches.*.phone' => ['required', 'string', 'max:20'],
            'branches.*.is_main' => ['sometimes', 'boolean'],
            'branches.*.opening_time' => ['nullable', 'date_format:H:i'],
            'branches.*.closing_time' => ['nullable', 'date_format:H:i', 'after:branches.*.opening_time'],
        ];
    }

    private function isUpdateRoute(): bool
    {
        return $this->routeIs('branches.update');
    }
    // public function messages(): array
    // {
    //     return [
    //         'branches.required' => __('validation_custom.branches_required'),
    //         'branches.array' => __('validation_custom.branches_array'),

    //         'branches.*.shipping_company_id.prohibited' => __('validation_custom.shipping_company_id_prohibited'),
    //         'branches.*.city_id.required' => __('validation_custom.city_id_required'),
    //         'branches.*.city_id.exists' => __('validation_custom.city_id_exists'),
    //         'branches.*.location.required' => __('validation_custom.location_required'),
    //         'branches.*.location.string' => __('validation_custom.location_string'),
    //         'branches.*.location.max' => __('validation_custom.location_max'),
    //         'branches.*.phone.required' => __('validation_custom.phone_required'),
    //         'branches.*.phone.string' => __('validation_custom.phone_string'),
    //         'branches.*.phone.max' => __('validation_custom.phone_max'),
    //         'branches.*.is_main.boolean' => __('validation_custom.is_main_boolean'),
    //         'branches.*.opening_time.date_format' => __('validation_custom.opening_time_format'),
    //         'branches.*.closing_time.date_format' => __('validation_custom.closing_time_format'),
    //         'branches.*.closing_time.after' => __('validation_custom.closing_time_after'),
    //     ];
    // }
    // protected function failedValidation(Validator $validator)
    // {
    //     $translatedErrors = [];

    //     foreach ($validator->errors()->toArray() as $field => $messages) {
    //         $translatedErrors[$field] = array_map(fn($msg) => __($msg), $messages);
    //     }

    //     throw new HttpResponseException(
    //         ResponseHelper::error(
    //             message: __('messages.validation_failed'),
    //             errors: $translatedErrors,
    //             statusCode: 422
    //         )
    //     );
    // }

}
