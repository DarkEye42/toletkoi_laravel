<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Listing;
use App\Models\ListingLifecycleEvent;
use App\Models\User;
use App\Notifications\ListingExpiredNotification;
use App\Notifications\ListingExpiryReminderNotification;
use App\Notifications\ListingRejectedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Owns every listing publication/moderation transition so the state machine
 * lives in one place instead of being duplicated in controllers.
 */
class ListingLifecycleService
{
    public const EVENT_APPROVED = 'approved';

    public const EVENT_REJECTED = 'rejected';

    public const EVENT_EXPIRED = 'expired';

    public const EVENT_REACTIVATED = 'reactivated';

    public const EVENT_REMINDER_25 = 'expiry_reminder_25';

    public const EVENT_REMINDER_28 = 'expiry_reminder_28';

    public const EVENT_ARCHIVED = 'archived';

    public const EVENT_REVIEW_REQUESTED = 'review_requested';

    public const EVENT_RESUBMITTED = 'resubmitted';

    public function durationDays(): int
    {
        return max(1, (int) setting('default_listing_duration', 30));
    }

    public function retentionDays(): int
    {
        return max(0, (int) setting('listing_retention_days', 60));
    }

    /**
     * Whether new/edited listings must pass admin moderation before going live.
     */
    public function approvalRequired(): bool
    {
        return filter_var(setting('listing_approval_required', true), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Publish a listing without moderation when the platform allows it.
     */
    public function publishAutomatically(Listing $listing): Listing
    {
        return DB::transaction(function () use ($listing) {
            $listing->refresh();
            $from = $listing->status;

            $listing->update([
                'status' => 'active',
                'rejection_reason' => null,
                'reviewed_at' => now(),
                'approved_by' => null,
                'published_at' => now(),
                'expires_at' => now()->addDays($this->durationDays()),
                'reminder_25_sent_at' => null,
                'reminder_28_sent_at' => null,
            ]);

            $this->recordEvent($listing, self::EVENT_APPROVED, null, $from, 'active', [
                'auto_approved' => true,
                'expires_at' => $listing->expires_at?->toIso8601String(),
            ]);

            return $listing->refresh();
        });
    }

    /**
     * Approve a listing and start a fresh 30-day publication window.
     */
    public function approve(Listing $listing, User $actor): Listing
    {
        return DB::transaction(function () use ($listing, $actor) {
            $listing->refresh();

            $from = $listing->status;
            $hadPublishedBefore = $listing->published_at !== null || $listing->publication_cycle > 1;

            $listing->update([
                'status' => 'active',
                'rejection_reason' => null,
                'reviewed_at' => now(),
                'approved_by' => $actor->id,
                'published_at' => now(),
                'expires_at' => now()->addDays($this->durationDays()),
                'reminder_25_sent_at' => null,
                'reminder_28_sent_at' => null,
                'publication_cycle' => $hadPublishedBefore ? $listing->publication_cycle + 1 : $listing->publication_cycle,
            ]);

            $this->recordEvent($listing, self::EVENT_APPROVED, $actor, $from, 'active', [
                'expires_at' => $listing->expires_at?->toIso8601String(),
                'publication_cycle' => $listing->publication_cycle,
            ]);

            AuditLog::log('listing.approved', $listing, ['status' => $from], [
                'status' => 'active',
                'approved_by' => $actor->id,
                'expires_at' => $listing->expires_at?->toIso8601String(),
            ], $actor->id);

            return $listing->refresh();
        });
    }

    /**
     * Reject a listing with a mandatory reason and notify the owner.
     */
    public function reject(Listing $listing, User $actor, string $reason): Listing
    {
        $listing = DB::transaction(function () use ($listing, $actor, $reason) {
            $listing->refresh();
            $from = $listing->status;

            $listing->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'approved_by' => $actor->id,
            ]);

            $this->recordEvent($listing, self::EVENT_REJECTED, $actor, $from, 'rejected', [], $reason);

            AuditLog::log('listing.rejected', $listing, ['status' => $from], [
                'status' => 'rejected',
                'rejection_reason' => $reason,
            ], $actor->id);

            return $listing->refresh();
        });

        $this->notifySafely($listing->user, new ListingRejectedNotification($listing), 'listing-rejected');

        return $listing;
    }

    /**
     * Any meaningful owner edit to a published or previously rejected listing
     * sends it back through moderation instead of letting changes go live.
     */
    public function submitForReview(Listing $listing, User $actor, string $trigger = 'owner_edit'): Listing
    {
        if (! in_array($listing->status, ['active', 'rejected', 'expired', 'inactive'], true)) {
            return $listing;
        }

        return DB::transaction(function () use ($listing, $actor, $trigger) {
            $listing->refresh();
            $from = $listing->status;

            $listing->update([
                'status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
                'approved_by' => null,
                'reminder_25_sent_at' => null,
                'reminder_28_sent_at' => null,
            ]);

            $this->recordEvent($listing, self::EVENT_RESUBMITTED, $actor, $from, 'pending', [
                'trigger' => $trigger,
            ]);

            return $listing->refresh();
        });
    }

    /**
     * Owner asks for a new publication cycle after expiry/inactivity.
     * The listing re-enters moderation rather than auto-publishing.
     */
    public function requestReactivation(Listing $listing, User $actor): Listing
    {
        return DB::transaction(function () use ($listing, $actor) {
            $listing->refresh();

            if (! $listing->canBeReactivated()) {
                return $listing;
            }

            $from = $listing->status;

            $listing->update([
                'status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
                'reminder_25_sent_at' => null,
                'reminder_28_sent_at' => null,
            ]);

            $this->recordEvent($listing, self::EVENT_REACTIVATED, $actor, $from, 'pending', [
                'publication_cycle' => $listing->publication_cycle,
            ]);

            return $listing->refresh();
        });
    }

    /**
     * Expire every active listing whose publication window has closed.
     *
     * @return int number of listings expired
     */
    public function expireDueListings(): int
    {
        $expired = 0;

        Listing::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($listings) use (&$expired) {
                foreach ($listings as $listing) {
                    DB::transaction(function () use ($listing) {
                        $listing->update(['status' => 'expired']);

                        $this->recordEvent($listing, self::EVENT_EXPIRED, null, 'active', 'expired');
                    });

                    $this->notifySafely($listing->user, new ListingExpiredNotification($listing), 'listing-expired');
                    $expired++;
                }
            });

        return $expired;
    }

    /**
     * Send the day-25 and day-28 reminders exactly once per publication cycle.
     *
     * @return array{reminder_25:int,reminder_28:int}
     */
    public function sendExpiryReminders(): array
    {
        $counts = ['reminder_25' => 0, 'reminder_28' => 0];

        Listing::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(5))
            ->whereNull('reminder_25_sent_at')
            ->orderBy('id')
            ->chunkById(100, function ($listings) use (&$counts) {
                foreach ($listings as $listing) {
                    $listing->update(['reminder_25_sent_at' => now()]);
                    $this->recordEvent($listing, self::EVENT_REMINDER_25, null, 'active', 'active', [
                        'expires_at' => $listing->expires_at?->toIso8601String(),
                    ]);
                    $this->notifySafely($listing->user, new ListingExpiryReminderNotification($listing, 5), 'listing-reminder-25');
                    $counts['reminder_25']++;
                }
            });

        Listing::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '>', now())
            ->where('expires_at', '<=', now()->addDays(2))
            ->whereNull('reminder_28_sent_at')
            ->orderBy('id')
            ->chunkById(100, function ($listings) use (&$counts) {
                foreach ($listings as $listing) {
                    $listing->update(['reminder_28_sent_at' => now()]);
                    $this->recordEvent($listing, self::EVENT_REMINDER_28, null, 'active', 'active', [
                        'expires_at' => $listing->expires_at?->toIso8601String(),
                    ]);
                    $this->notifySafely($listing->user, new ListingExpiryReminderNotification($listing, 2), 'listing-reminder-28');
                    $counts['reminder_28']++;
                }
            });

        return $counts;
    }

    /**
     * Archive listings that have been expired longer than the retention
     * window, redact personal contact fields and remove their media.
     *
     * @return int number of listings archived
     */
    public function archiveExpiredListings(): int
    {
        $cutoff = now()->subDays($this->retentionDays());
        $archived = 0;

        Listing::query()
            ->whereIn('status', ['expired', 'inactive'])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $cutoff)
            ->orderBy('id')
            ->chunkById(50, function ($listings) use (&$archived) {
                foreach ($listings as $listing) {
                    $paths = $listing->images()
                        ->get()
                        ->flatMap(fn ($image) => array_filter([$image->path, $image->thumbnail_path]))
                        ->all();

                    DB::transaction(function () use ($listing) {
                        $from = $listing->status;

                        $listing->update([
                            'status' => 'archived',
                            'contact_name' => null,
                            'contact_phone' => null,
                            'contact_email' => null,
                        ]);

                        $listing->images()->delete();
                        $listing->stats()->delete();

                        $this->recordEvent($listing, self::EVENT_ARCHIVED, null, $from, 'archived', [
                            'retention_days' => $this->retentionDays(),
                        ]);
                    });

                    foreach (array_filter($paths) as $path) {
                        try {
                            Storage::disk('public')->delete($path);
                        } catch (\Throwable $e) {
                            Log::warning('Failed to delete archived listing media.', [
                                'listing_id' => $listing->id,
                                'path' => $path,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }

                    $archived++;
                }
            });

        return $archived;
    }

    public function recordEvent(
        Listing $listing,
        string $event,
        ?User $actor = null,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        array $metadata = [],
        ?string $notes = null,
    ): ListingLifecycleEvent {
        return ListingLifecycleEvent::create([
            'listing_id' => $listing->id,
            'event' => $event,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'actor_id' => $actor?->id,
            'notes' => $notes,
            'metadata' => $metadata ?: null,
        ]);
    }

    /**
     * Notification delivery must never block moderation or scheduled jobs.
     */
    protected function notifySafely(?User $user, object $notification, string $context): void
    {
        if (! $user) {
            return;
        }

        try {
            $user->notify($notification);
        } catch (\Throwable $e) {
            Log::warning("Notification failed: {$context}", [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
