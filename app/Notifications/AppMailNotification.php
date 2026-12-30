<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppMailNotification extends Notification
{
    use Queueable;

    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public string $subjectLine,
        public array $lines = [],
        public ?string $actionUrl = null,
        public ?string $actionText = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->subjectLine)
            ->greeting('Halo,');

        foreach ($this->lines as $line) {
            $message->line($line);
        }

        if ($this->actionUrl) {
            $message->action($this->actionText ?? 'Buka', $this->actionUrl);
        }

        return $message->salutation('Salam hangat, '.site_setting('site_name', config('app.name')));
    }
}
