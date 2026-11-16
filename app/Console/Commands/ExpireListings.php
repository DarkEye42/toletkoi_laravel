<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ListingLifecycleService;
use Illuminate\Console\Command;

class ExpireListings extends Command
{
    protected $signature = 'listings:expire';

    protected $description = 'Expire active listings whose 30-day publication window has ended.';

    public function handle(ListingLifecycleService $lifecycle): int
    {
        $count = $lifecycle->expireDueListings();

        $this->info("Expired {$count} listing(s).");

        return self::SUCCESS;
    }
}
