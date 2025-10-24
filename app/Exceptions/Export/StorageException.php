<?php

namespace App\Exceptions\Export;

class StorageException extends ExportException
{
    protected string $errorCode = 'EXPORT_STORAGE_ERROR';
    protected bool $isRetryable = true;

    public function getUserMessage(): string
    {
        return 'Unable to save the export file. This may be due to insufficient storage space.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'Try the export again in a few minutes',
            'Reduce the amount of data being exported',
            'Contact your administrator about storage space',
            'Try a different export format that may be smaller',
        ];
    }
}