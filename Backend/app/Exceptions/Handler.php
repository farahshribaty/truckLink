<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class Handler extends Exception
{
    public function render($request, Throwable $exception)
    {
        return response()->json([
            'error' => 'Something went wrong',
            'message' => app()->isLocal() ? $exception->getMessage() : null,
        ], 500);
    }
}
