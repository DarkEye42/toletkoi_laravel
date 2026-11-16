<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactMessageReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public ContactMessage $contactMessage,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('New contact form message: ' . $this->contactMessage->subject)
            ->greeting('New website enquiry')
            ->line('From: ' . $this->contactMessage->name . ' <' . $this->contactMessage->email . '>')
            ->line('Phone: ' . ($this->contactMessage->phone ?: 'Not provided'))
            ->line('Subject: ' . $this->contactMessage->subject)
            ->line($this->contactMessage->message);
    }
}
