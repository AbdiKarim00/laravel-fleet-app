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

class AccessRequestApprovalNeeded extends Mailable implements ShouldQueue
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
        $rendered = $this->templateService->renderTemplate('access-request-approval-needed', $templateData);

        return new Envelope(
            subject: $rendered['subject'],
            tags: ['access-request', 'approval-needed'],
            metadata: [
                'request_id' => $this->accessRequest->id,
                'priority' => $this->accessRequest->priority,
                'template_name' => 'access-request-approval-needed',
            ],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $templateData = $this->templateService->prepareAccessRequestData($this->accessRequest);
        $rendered = $this->templateService->renderTemplate('access-request-approval-needed', $templateData);

        return new Content(
            html: $rendered['content'],
            with: [
                'request' => $this->accessRequest,
                'approvalUrl' => route('access-requests.approvals.index'),
                'requestDetails' => [
                    'name' => $this->accessRequest->name,
                    'email' => $this->accessRequest->email,
                    'department' => $this->accessRequest->department,
                    'position' => $this->accessRequest->position,
                    'requested_role' => $this->accessRequest->requested_role,
                    'request_type' => $this->accessRequest->getFormattedRequestType(),
                    'priority' => $this->accessRequest->getFormattedPriority(),
                    'business_justification' => $this->accessRequest->business_justification,
                    'submitted_at' => $this->accessRequest->created_at->format('M j, Y g:i A'),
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