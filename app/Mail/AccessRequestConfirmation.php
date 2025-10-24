<?php

namespace App\Mail;

use App\Models\AccessRequest;
use App\Services\MailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccessRequestConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public AccessRequest $accessRequest;
    private MailTemplateService $templateService;

    /**
     * Create a new message instance.
     */
    public function __construct(AccessRequest $accessRequest)
    {
        $this->accessRequest = $accessRequest;
        $this->templateService = app(MailTemplateService::class);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $templateData = $this->templateService->prepareAccessRequestData($this->accessRequest);
        $rendered = $this->templateService->renderTemplate('access-request-confirmation', $templateData);

        return new Envelope(
            subject: $rendered['subject'],
            tags: ['access-request', 'confirmation'],
            metadata: [
                'request_id' => $this->accessRequest->id,
                'template_name' => 'access-request-confirmation',
            ],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $templateData = $this->templateService->prepareAccessRequestData($this->accessRequest);
        $rendered = $this->templateService->renderTemplate('access-request-confirmation', $templateData);

        return new Content(
            html: $rendered['content'],
            with: [
                'request' => $this->accessRequest,
                'trackingUrl' => route('access-request.status', $this->accessRequest->id),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     */
    public function attachments(): array
    {
        return [];
    }
}