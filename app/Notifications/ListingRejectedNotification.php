<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingRejectedNotification extends Notification implements ShouldQueue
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
            'title' => 'Listing needs attention',
            'message' => "\"{$this->listing->title}\" was rejected: " . ($this->listing->rejection_reason ?: 'Not specified'),
            'listing_id' => $this->listing->id,
            'action_url' => route('dashboard.listings.edit', $this->listing),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your listing needs attention — ' . $this->listing->title)
            ->greeting("Hello {$notifiable->name}!")
            ->line('Your listing was not approved in its current form.')
            ->line("**{$this->listing->title}**")
            ->line('Reason: ' . ($this->listing->rejection_reason ?: 'Not specified'))
            ->line('You can edit the listing and submit it for review again from your dashboard.')
            ->action('Manage Listings', route('dashboard.listings.index'))
            ->salutation('Best regards, The ToLetKoi Team');
    }
}
