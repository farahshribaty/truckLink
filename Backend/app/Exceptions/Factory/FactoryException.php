<?php

namespace App\Exceptions\Factory;

use App\Exceptions\AppException;

/**
 * Base exception for all factory-related errors
 */
class FactoryException extends AppException
{
    /**
     * Create a new factory exception instance.
     *
     * @param string $message Error message (can be a translation key)
     * @param mixed $data Additional error data
     * @param string|null $devMessage Developer message for debugging
     * @param int $code HTTP status code
     * @param \Throwable|null $previous Previous exception
     */
    public function __construct(
        string $message = 'messages.factory_error',
        $data = null,
        ?string $devMessage = null,
        int $code = 400,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $data, $devMessage, $code, $previous);
    }
}