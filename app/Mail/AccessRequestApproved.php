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

class AccessRequestApproved extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public AccessRequest $accessRequest;
    private MailTemplateService $templateService;
    private array $additionalData;

    /**
     * Create a new message instance.
     */
    public function __construct(AccessRequest $accessRequest, array $additionalData = [])
    {
        $this->accessRequest = $accessRequest;
        $this->additionalData = $additionalData;
        $this->templateService = app(MailTemplateService::class);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $templateData = $this->templateService->prepareAccessRequestData(
            $this->accessRequest, 
            $this->additionalData
        );
        $rendered = $this->templateService->renderTemplate('access-request-approved', $templateData);

        return new Envelope(
            subject: $rendered['subject'],
            tags: ['access-request', 'approved'],
            metadata: [
                'request_id' => $this->accessRequest->id,
                'user_id' => $this->accessRequest->user_id,
                'template_name' => 'access-request-approved',
            ],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $templateData = $this->templateService->prepareAccessRequestData(
            $this->accessRequest, 
            $this->additionalData
        );
        $rendered = $this->templateService->renderTemplate('access-request-approved', $templateData);

        return new Content(
            html: $rendered['content'],
            with: [
                'request' => $this->accessRequest,
                'user' => $this->accessRequest->user,
                'loginUrl' => route('login'),
                'requestDetails' => [
                    'name' => $this->accessRequest->name,
                    'email' => $this->accessRequest->email,
                    'requested_role' => $this->accessRequest->requested_role,
                    'department' => $this->accessRequest->department,
                    'approved_at' => $this->accessRequest->approved_at?->format('M j, Y g:i A'),
                    'approved_by' => $this->accessRequest->approvedBy?->name,
                ],
                'nextSteps' => [
                    'You will receive login credentials in a separate email',
                    'Please change your password on first login',
                    'Contact IT support if you need assistance',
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