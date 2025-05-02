<?php

namespace App\Exceptions;

use Exception;

/**
 * Base application exception class that all custom exceptions extend from.
 */
class AppException extends Exception
{
    /**
     * The extra data associated with the exception.
     *
     * @var mixed
     */
    protected $data = null;

    /**
     * Developer-oriented message for debugging.
     *
     * @var string|null
     */
    protected $devMessage = null;

    /**
     * Create a new application exception instance.
     *
     * @param string $message User-friendly message (can be a language key)
     * @param mixed $data Additional data to return with the response
     * @param string|null $devMessage Developer-oriented message for debugging
     * @param int $code HTTP status code
     * @param \Throwable|null $previous Previous exception
     * @return void
     */
    public function __construct(
        string $message = 'messages.error',
        $data = null,
        ?string $devMessage = null,
        int $code = 400,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        $this->data = $data;
        $this->devMessage = $devMessage ?? $message;
    }

    /**
     * Get the data associated with the exception.
     *
     * @return mixed
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * Get developer message for debugging.
     *
     * @return string|null
     */
    public function getDevMessage(): ?string
    {
        return $this->devMessage;
    }
}