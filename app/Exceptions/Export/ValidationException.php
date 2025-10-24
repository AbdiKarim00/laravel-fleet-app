<?php

namespace App\Exceptions\Export;

class ValidationException extends ExportException
{
    protected string $errorCode = 'EXPORT_VALIDATION_ERROR';
    protected bool $isRetryable = false;

    public function getUserMessage(): string
    {
        return 'The export request contains invalid parameters. Please check your input and try again.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'Verify all required fields are provided',
            'Check that format is supported',
            'Ensure data filters are valid',
            'Confirm user has necessary permissions',
        ];
    }
}