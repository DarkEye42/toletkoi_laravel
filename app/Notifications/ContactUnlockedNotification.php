<?php

namespace App\Notifications;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContactUnlockedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public User $user,
        public Listing $listing,
        public int $creditsUsed,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Contact unlocked',
            'message' => "Unlocked contact for \"{$this->listing->title}\" ({$this->creditsUsed} credits).",
            'listing_id' => $this->listing->id,
            'credits_used' => $this->creditsUsed,
            'action_url' => $this->listing->getUrl(),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $costText = $this->creditsUsed > 0
            ? "{$this->creditsUsed} credits were deducted from your wallet."
            : 'No credits were used (covered by your subscription).';

        return (new MailMessage)
            ->subject('Contact Unlocked — ' . $this->listing->title)
            ->greeting("Hello {$this->user->name}!")
            ->line("You have successfully unlocked the contact details for:")
            ->line("**{$this->listing->title}**")
            ->line("📍 {$this->listing->address}")
            ->line($costText)
            ->line("**Contact Name:** {$this->listing->contact_name}")
            ->line("**Phone:** {$this->listing->contact_phone}")
            ->action('View Listing', $this->listing->getUrl())
            ->salutation('Best regards, The ToLetKoi Team');
    }
}
