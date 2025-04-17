<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ResponseHelper
{
    /**
     * Return a success response.
     *
     * @param string|null $message
     * @param mixed|null $data
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function success($message = null, $data = null, int $statusCode = 200): JsonResponse
    {
        $responseElements = [
            'success' => true,
        ];

        if (isset($message)) {
            $responseElements['message'] = $message;
        }

        if (isset($data)) {
            $responseElements['data'] = $data;
        }
        return response()->json($responseElements, $statusCode);
    }

    /**
     * Return an error response.
     *
     * @param string $message
     * @param mixed|null $data
     * @param mixed|null $errors
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function error($message = 'Error', $data = null, $errors = null, int $statusCode = 400): JsonResponse
    {
        $responseElements = [
            'success' => false,
            'message' => $message,
        ];
        if (isset($data)) {
            $responseElements['data'] = $data;
        }
        if (isset($errors)) {
            $responseElements['errors'] = $errors;
        }
        return response()->json($responseElements, $statusCode);
    }

    /**
     * Return a validation error response.
     *
     * @param mixed|null $errors
     * @return JsonResponse
     */
    public static function validationError($errors = null): JsonResponse
    {
        return self::error(
            LanguageHelper::getMessage(
                'أخطاء في التحقق من البيانات',
                'Validation errors'
            ),
            null,
            $errors,
            422
        );
    }

    /**
     * Return a forbidden error response.
     *
     * @param mixed|null $data
     * @return JsonResponse
     */
    public static function forbidden($data = null): JsonResponse
    {
        return self::error(
            LanguageHelper::getMessage(
                'ممنوع الوصول',
                'Forbidden'
            ),
            $data,
            null,
            403
        );
    }

    /**
     * Return an unauthenticated error response.
     *
     * @return JsonResponse
     */
    public static function unauthenticated(): JsonResponse
    {
        return self::error(
            LanguageHelper::getMessage(
                'غير مصرح',
                'Unauthenticated'
            ),
            null,
            null,
            401
        );
    }

    /**
     * Return a success response with localized message.
     *
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @param mixed|null $data
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function localizedSuccess(string $arMessage, string $enMessage, $data = null, int $statusCode = 200): JsonResponse
    {
        return self::success(
            LanguageHelper::getMessage($arMessage, $enMessage),
            $data,
            $statusCode
        );
    }

    /**
     * Return an error response with localized message.
     *
     * @param string $arMessage Arabic message
     * @param string $enMessage English message
     * @param mixed|null $data
     * @param mixed|null $errors
     * @param int $statusCode
     * @return JsonResponse
     */
    public static function localizedError(string $arMessage, string $enMessage, $data = null, $errors = null, int $statusCode = 400): JsonResponse
    {
        return self::error(
            LanguageHelper::getMessage($arMessage, $enMessage),
            $data,
            $errors,
            $statusCode
        );
    }
}