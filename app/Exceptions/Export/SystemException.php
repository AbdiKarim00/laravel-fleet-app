<?php

namespace App\Exceptions\Export;

class SystemException extends ExportException
{
    protected string $errorCode = 'EXPORT_SYSTEM_ERROR';
    protected bool $isRetryable = true;

    public function getUserMessage(): string
    {
        return 'A system error occurred during export. The system will automatically retry.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'The system will automatically retry this export',
            'Try the export again in a few minutes',
            'Contact support if the issue persists',
            'Check system status page for known issues',
        ];
    }
}