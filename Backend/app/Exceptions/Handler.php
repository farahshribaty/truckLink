<?php

namespace App\Exceptions;

use App\Exceptions\Factory\FactoryException;
use App\Exceptions\Factory\AuthenticationException;
use App\Exceptions\Factory\NotAuthorizedException;
use App\Helpers\ResponseHelper;
use Illuminate\Auth\AuthenticationException as LaravelAuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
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

        // Handle Laravel authentication exceptions
        $this->renderable(function (LaravelAuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::unauthenticated();
            }
        });

        // Handle Factory authentication exceptions
        $this->renderable(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    $e->getMessage(),
                    null,
                    ['error' => $e->getDevMessage()],
                    401
                );
            }
        });

        // Handle Factory unauthorized exceptions
        $this->renderable(function (NotAuthorizedException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    $e->getMessage(),
                    $e->getData(),
                    ['error' => $e->getDevMessage()],
                    403
                );
            }
        });

        // Handle validation exceptions
        $this->renderable(function (ValidationException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::validationError($e->errors());
            }
        });

        // Handle model not found exceptions
        $this->renderable(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    'messages.record_not_found',
                    null,
                    ['model' => class_basename($e->getModel())],
                    404
                );
            }
        });

        // Handle factory exceptions
        $this->renderable(function (FactoryException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    $e->getMessage(),
                    $e->getData(),
                    ['error' => $e->getDevMessage()],
                    $e->getCode() ?: 400
                );
            }
        });

        // Handle route not found exceptions
        $this->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    'messages.not_found',
                    null,
                    ['error' => $e->getMessage()],
                    404
                );
            }
        });

        // Handle access denied exceptions
        $this->renderable(function (AccessDeniedHttpException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    'messages.forbidden',
                    null,
                    ['error' => $e->getMessage()],
                    403
                );
            }
        });

        // Handle method not allowed exceptions
        $this->renderable(function (MethodNotAllowedHttpException $e, $request) {
            if ($request->expectsJson()) {
                return ResponseHelper::error(
                    'messages.method_not_allowed',
                    null,
                    ['error' => $e->getMessage()],
                    405
                );
            }
        });

        // Handle all other error types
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