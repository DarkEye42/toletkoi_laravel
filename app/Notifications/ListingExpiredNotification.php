<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingExpiredNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Listing $listing,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Listing expired',
            'message' => "\"{$this->listing->title}\" has expired. You can reactivate it from your dashboard.",
            'listing_id' => $this->listing->id,
            'action_url' => route('dashboard.listings.show', $this->listing),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your listing has expired — ' . $this->listing->title)
            ->greeting("Hello {$notifiable->name}!")
            ->line("**{$this->listing->title}** is no longer visible to tenants because its 30-day publication window ended.")
            ->line('You can reactivate it any time from your dashboard; reactivation starts a new publication cycle.')
            ->action('Reactivate Listing', route('dashboard.listings.index'))
            ->salutation('Best regards, The ToLetKoi Team');
    }
}
