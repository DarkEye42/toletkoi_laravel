<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Verification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class VerificationReviewedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Verification $verification,
        public bool $approved,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $type = $this->verification->verificationType?->name ?? 'Verification';

        return [
            'title' => $this->approved
                ? "{$type} verification approved"
                : "{$type} verification needs attention",
            'message' => $this->approved
                ? 'Your verified badge is now active on your profile and listings.'
                : 'Please review the feedback and resubmit your documents.',
            'action_url' => url('/dashboard/verification'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $type = $this->verification->verificationType?->name ?? 'Verification';
        $message = (new MailMessage)
            ->subject(($this->approved ? 'Verification approved' : 'Verification needs attention') . ' — ' . $type)
            ->greeting("Hello {$notifiable->name}!");

        if ($this->approved) {
            $message->line("Your {$type} verification has been approved.")
                ->line('A verified badge now appears on your profile and listings.');
        } else {
            $message->line("Your {$type} verification was not approved.")
                ->line('Reason: ' . ($this->verification->rejection_reason ?: 'Not specified'))
                ->line('You can submit a new document from your dashboard.');
        }

        return $message
            ->action('View Verification', route('dashboard.verification.index'))
            ->salutation('Best regards, The ToLetKoi Team');
    }
}
