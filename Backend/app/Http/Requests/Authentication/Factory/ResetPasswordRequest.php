<?php

namespace App\Http\Requests\Authentication\Factory;

use Illuminate\Foundation\Http\FormRequest;
use App\Helpers\LanguageHelper;

class ResetPasswordRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\Rule|array|string>
     */
    public function rules()
    {
        return [
            'token' => 'required|string',
            'email' => 'required|email|exists:factory_users,email',
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    /**
     * Get custom error messages.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'email.exists' => LanguageHelper::getMessage(
                'لا يمكننا العثور على مستخدم بهذا البريد الإلكتروني.',
                'We cannot find a user with that email address.'
            ),
            'password.confirmed' => LanguageHelper::getMessage(
                'تأكيد كلمة المرور غير متطابق.',
                'The password confirmation does not match.'
            ),
        ];
    }
}