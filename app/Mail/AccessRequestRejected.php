<?php

namespace App\Mail;

use App\Models\AccessRequest;
use App\Services\MailTemplateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccessRequestRejected extends Mailable implements ShouldQueue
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
        $rendered = $this->templateService->renderTemplate('access-request-rejected', $templateData);

        return new Envelope(
            subject: $rendered['subject'],
            tags: ['access-request', 'rejected'],
            metadata: [
                'request_id' => $this->accessRequest->id,
                'rejected_by' => $this->accessRequest->rejected_by,
                'template_name' => 'access-request-rejected',
            ],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $templateData = $this->templateService->prepareAccessRequestData($this->accessRequest);
        $rendered = $this->templateService->renderTemplate('access-request-rejected', $templateData);

        return new Content(
            html: $rendered['content'],
            with: [
                'request' => $this->accessRequest,
                'contactUrl' => route('contact-admin'),
                'requestDetails' => [
                    'name' => $this->accessRequest->name,
                    'email' => $this->accessRequest->email,
                    'requested_role' => $this->accessRequest->requested_role,
                    'department' => $this->accessRequest->department,
                    'rejected_at' => $this->accessRequest->rejected_at?->format('M j, Y g:i A'),
                    'rejected_by' => $this->accessRequest->rejectedBy?->name,
                    'rejection_reason' => $this->accessRequest->rejection_reason,
                ],
                'nextSteps' => [
                    'Review the rejection reason provided',
                    'Address any issues mentioned in the feedback',
                    'You may submit a new request if circumstances change',
                    'Contact the administrator if you have questions',
                ],
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}