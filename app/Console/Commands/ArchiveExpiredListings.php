<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ListingLifecycleService;
use Illuminate\Console\Command;

class ArchiveExpiredListings extends Command
{
    protected $signature = 'listings:archive-expired';

    protected $description = 'Archive listings expired longer than the retention window and remove their media.';

    public function handle(ListingLifecycleService $lifecycle): int
    {
        $count = $lifecycle->archiveExpiredListings();

        $this->info("Archived {$count} listing(s).");

        return self::SUCCESS;
    }
}
