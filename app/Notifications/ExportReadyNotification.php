<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExportReadyNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected string $subject,
        protected string $url,
        protected ?string $path = null
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->subject . ' Export Ready')
            ->greeting('Hello ' . ($notifiable->name ?? ''))
            ->line('Your export is ready for download: ' . $this->subject)
            ->action('Download', $this->url)
            ->line('If the button does not work, copy this URL: ' . $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'subject' => $this->subject,
            'url' => $this->url,
            'path' => $this->path,
        ];
    }
}
