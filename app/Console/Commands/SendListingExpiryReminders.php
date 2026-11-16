<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ListingLifecycleService;
use Illuminate\Console\Command;

class SendListingExpiryReminders extends Command
{
    protected $signature = 'listings:send-expiry-reminders';

    protected $description = 'Email owners of listings expiring in 5 days (day 25) and 2 days (day 28).';

    public function handle(ListingLifecycleService $lifecycle): int
    {
        $counts = $lifecycle->sendExpiryReminders();

        $this->info("Expiry reminders sent: {$counts['reminder_25']} day-25, {$counts['reminder_28']} day-28.");

        return self::SUCCESS;
    }
}
