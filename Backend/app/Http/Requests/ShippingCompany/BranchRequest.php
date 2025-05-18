<?php

namespace App\Http\Requests\ShippingCompany;

use Illuminate\Foundation\Http\FormRequest;

class BranchRequest extends FormRequest
{
    public function rules(): array
    {
        if ($this->isUpdateRoute()) {
            return [
                'shipping_company_id' => ['prohibited'],
                'city_id'       => ['sometimes', 'exists:cities,id'],
                'location'      => ['sometimes', 'string', 'max:255'],
                'lat'           => ['sometimes', 'numeric' , 'between:-90,90'],
                'long'          => ['sometimes', 'numeric' , 'between:-180,180'],
                'phone'         => ['sometimes', 'string', 'max:20'],
                'is_main'       => ['sometimes', 'boolean'],
            ];
        }

        return [
            'branches'           => ['required', 'array'],
            'branches.*.shipping_company_id' => ['prohibited'],
            'branches.*.city_id' => ['required', 'exists:cities,id'],
            'branches.*.location'=> ['required', 'string', 'max:255'],
            'branches.*.lat'     => ['required', 'numeric' , 'between:-90,90'],
            'branches.*.long'    => ['required', 'numeric' , 'between:-180,180'],
            'branches.*.phone'   => ['required', 'string', 'max:20'],
            'branches.*.is_main' => ['sometimes', 'boolean'],
        ];
    }

    private function isUpdateRoute(): bool
    {
        return $this->routeIs('branches.update');
    }
    
    public function attributes(): array
    {
        return trans('validation.attributes');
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
