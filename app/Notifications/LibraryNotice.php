<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Нэг төрлийн мэдэгдэл: вэб дээрх хонх (database) ба/эсвэл имэйл (Gmail SMTP).
 * Вэб мэдэгдлийг хөтөч 5 секунд тутам AJAX-аар татаж toast болгон харуулна.
 */
class LibraryNotice extends Notification
{
    public function __construct(
        public string $message,
        public string $url,
        public bool $mail = false,
        public bool $database = true,
    ) {
    }

    public function via(object $notifiable): array
    {
        return array_values(array_filter([
            $this->database ? 'database' : null,
            $this->mail ? 'mail' : null,
        ]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Онлайн номын сан — мэдэгдэл')
            ->greeting('Сайн байна уу, ' . $notifiable->name . '!')
            ->line($this->message)
            ->action('Самбар руу орох', $this->url);
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'url' => $this->url];
    }
}
