<?php

namespace App\Mail;

use App\Models\User;
use App\Models\AccessRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeNewUser extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public User $user;
    public AccessRequest $accessRequest;
    public string $temporaryPassword;

    /**
     * Create a new message instance.
     */
    public function __construct(User $user, AccessRequest $accessRequest, string $temporaryPassword = '')
    {
        $this->user = $user;
        $this->accessRequest = $accessRequest;
        $this->temporaryPassword = $temporaryPassword ?: $user->temp_password ?? '';
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Welcome to Fleet Management System - Your Account is Ready",
            tags: ['welcome', 'new-user', 'credentials'],
            metadata: [
                'user_id' => $this->user->id,
                'request_id' => $this->accessRequest->id,
            ],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.welcome.new-user',
            with: [
                'user' => $this->user,
                'request' => $this->accessRequest,
                'credentials' => [
                    'email' => $this->user->email,
                    'personal_number' => $this->user->personal_number,
                    'temporary_password' => $this->temporaryPassword,
                ],
                'loginUrl' => route('login'),
                'supportUrl' => route('contact-admin'),
                'userDetails' => [
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                    'department' => $this->user->department,
                    'position' => $this->user->position,
                    'role' => $this->user->role?->name,
                    'employee_id' => $this->user->employee_id,
                ],
                'importantNotes' => [
                    'You must change your password on first login',
                    'Your temporary password will expire in 24 hours',
                    'Keep your login credentials secure',
                    'Contact IT support if you experience any issues',
                ],
                'systemInfo' => [
                    'system_name' => config('app.name', 'Fleet Management System'),
                    'login_url' => route('login'),
                    'support_email' => config('mail.support_address', 'support@company.com'),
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