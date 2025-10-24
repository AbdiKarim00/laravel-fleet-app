<?php

namespace App\Exceptions\Export;

class FormatGenerationException extends ExportException
{
    protected string $errorCode = 'EXPORT_FORMAT_GENERATION_ERROR';
    protected bool $isRetryable = true;

    public function getUserMessage(): string
    {
        return 'Failed to generate the export file in the requested format. Please try a different format.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'Try exporting in a different format (Excel, PDF, CSV, JSON)',
            'Reduce the amount of data being exported',
            'Check if the selected format supports all requested features',
            'Contact support if the issue persists',
        ];
    }
}