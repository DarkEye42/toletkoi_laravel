<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\Listing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ListingSubmittedNotification extends Notification implements ShouldQueue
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
            'title' => 'Listing submitted for review',
            'message' => "\"{$this->listing->title}\" has been submitted and is awaiting moderation.",
            'listing_id' => $this->listing->id,
            'action_url' => route('dashboard.listings.show', $this->listing),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Listing submitted for review — ' . $this->listing->title)
            ->greeting("Hello {$notifiable->name}!")
            ->line('Thanks for submitting your property to ToLetKoi.')
            ->line("**{$this->listing->title}**")
            ->line('Our moderation team usually reviews new listings within 24 hours.')
            ->action('View My Listings', route('dashboard.listings.index'))
            ->salutation('Best regards, The ToLetKoi Team');
    }
}
