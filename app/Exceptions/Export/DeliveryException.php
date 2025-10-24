<?php

namespace App\Exceptions\Export;

class DeliveryException extends ExportException
{
    protected string $errorCode = 'EXPORT_DELIVERY_ERROR';
    protected bool $isRetryable = true;

    public function getUserMessage(): string
    {
        return 'The export was generated successfully but could not be delivered. Please try downloading it directly.';
    }

    public function getSuggestedActions(): array
    {
        return [
            'Try downloading the export directly from the system',
            'Check your email settings if using email delivery',
            'Verify network connectivity for external delivery methods',
            'Contact support if delivery continues to fail',
        ];
    }
}