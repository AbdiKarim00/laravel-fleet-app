<?php

namespace App\Exceptions\Export;

use Exception;

abstract class ExportException extends Exception
{
    protected array $context = [];
    protected string $errorCode = '';
    protected bool $isRetryable = false;

    public function __construct(string $message = '', array $context = [], ?Exception $previous = null)
    {
        $this->context = $context;
        parent::__construct($message, 0, $previous);
    }

    /**
     * Get additional context information
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Get error code for this exception type
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Check if this error is retryable
     */
    public function isRetryable(): bool
    {
        return $this->isRetryable;
    }

    /**
     * Get user-friendly error message
     */
    public function getUserMessage(): string
    {
        return $this->getMessage();
    }

    /**
     * Get suggested actions for this error
     */
    public function getSuggestedActions(): array
    {
        return [];
    }

    /**
     * Convert to array for logging/API responses
     */
    public function toArray(): array
    {
        return [
            'type' => static::class,
            'message' => $this->getMessage(),
            'user_message' => $this->getUserMessage(),
            'error_code' => $this->getErrorCode(),
            'is_retryable' => $this->isRetryable(),
            'context' => $this->getContext(),
            'suggested_actions' => $this->getSuggestedActions(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
        ];
    }
}