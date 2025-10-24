<?php

namespace App\Exceptions\Export;

class DataExtractionException extends ExportException
{
    protected string $errorCode = 'EXPORT_DATA_EXTRACTION_ERROR';
    protected bool $isRetryable = true;

    public function getUserMessage(): string
    {
        return 'Unable to retrieve data for export. This may be a temporary issue.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'Try the export again in a few minutes',
            'Check if the data source is available',
            'Reduce the date range or apply filters to limit data size',
            'Contact support if the issue persists',
        ];
    }
}