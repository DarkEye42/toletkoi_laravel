<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingExpiryReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Listing $listing,
        public int $daysLeft,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        $when = $this->daysLeft === 1 ? 'tomorrow' : "in {$this->daysLeft} days";

        return [
            'title' => "Listing expires {$when}",
            'message' => "\"{$this->listing->title}\" will expire {$when}.",
            'listing_id' => $this->listing->id,
            'days_left' => $this->daysLeft,
            'action_url' => route('dashboard.listings.show', $this->listing),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $when = $this->daysLeft === 1 ? 'tomorrow' : "in {$this->daysLeft} days";

        return (new MailMessage)
            ->subject('Your listing expires ' . $when . ' — ' . $this->listing->title)
            ->greeting("Hello {$notifiable->name}!")
            ->line("**{$this->listing->title}** expires {$when}.")
            ->line('Reactivate it from your dashboard to keep receiving tenant enquiries.')
            ->action('Review My Listings', route('dashboard.listings.index'))
            ->salutation('Best regards, The ToLetKoi Team');
    }
}
