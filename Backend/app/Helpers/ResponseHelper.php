<?php

namespace App\Helpers;

use Illuminate\Http\JsonResponse;

class ResponseHelper
{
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

    public static function error($message = 'Error', $data = null, $errors = null, int $statusCode = 400): JsonResponse
    {
        $responseElements = [
            'success' => false,
            'message' => $message,
        ];
        if (isset($data)) {
            $responseElements['data'] =  $data;
        }
        if (isset($errors)) {
            $responseElements['errors'] =  $errors;
        }
        return response()->json($responseElements, $statusCode);
    }

    public static function validationError($errors = null): JsonResponse
    {
        $responseElements = [
            'success' => false,
            'message' => 'Validation errors',
        ];

        if (isset($errors)) {
            $responseElements['errors'] = $errors;
        }

        return response()->json($responseElements, 422);
    }



    public static function forbidden($data = null): JsonResponse
    {
        $responseElements = [
            'success' => false,
            'message' => 'Forbidden',
        ];

        if (isset($data)) {
            $responseElements['data'] =  $data;
        }
        return response()->json($responseElements, 403);
    }



    public static function Unauthenticated(): JsonResponse
    {
        $responseElements = [
            'success' => false,
            'message' => 'Unauthenticated',
        ];

        return response()->json($responseElements, 401);
    }
}
