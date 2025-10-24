<?php

namespace App\Exceptions\Export;

class ProcessingException extends ExportException
{
    protected string $errorCode = 'EXPORT_PROCESSING_ERROR';
    protected bool $isRetryable = true;

    public function getUserMessage(): string
    {
        return 'An error occurred while processing your export. The system will automatically retry.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'The system will automatically retry this export',
            'Try reducing the amount of data being exported',
            'Check if all required data is available',
            'Contact support if retries continue to fail',
        ];
    }
}