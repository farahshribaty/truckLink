<?php

namespace App\Exceptions;

use App\Exceptions\Admin\FactoryException;
use App\Helpers\ResponseHelper;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // معالجة أخطاء المصادقة
        $this->renderable(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::unauthenticated();
            }
        });

        // معالجة أخطاء التحقق
        $this->renderable(function (ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::validationError($e->errors());
            }
        });

        // معالجة استثناءات المصانع
        $this->renderable(function (FactoryException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    $e->getMessage(),
                    $e->getData(),
                    ['error' => $e->getDevMessage()],
                    $e->getCode()
                );
            }
        });
        
        // معالجة استثناءات النموذج غير الموجود
        $this->renderable(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    'messages.not_found',
                    null,
                    ['error' => $e->getMessage()],
                    404
                );
            }
        });

        // معالجة جميع أنواع الأخطاء الأخرى
        $this->renderable(function (Throwable $e, $request) {
            if ($request->expectsJson()) {
                $message = app()->environment('production') ? 'messages.server_error' : $e->getMessage();
                $devMessage = app()->environment('production') ? null : [
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ];
                
                return ResponseHelper::error($message, null, ['error' => $devMessage], 500);
            }
        });
    }
}