<?php

namespace App\Exceptions\Admin;

use App\Exceptions\AppException;

/**
 * Base exception class for factory-related errors.
 */
class FactoryException extends AppException
{
    /**
     * Create a new factory exception instance.
     *
     * @param string $message
     * @param mixed $data
     * @param string|null $devMessage
     * @param int $code
     * @param \Throwable|null $previous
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