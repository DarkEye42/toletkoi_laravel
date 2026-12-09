<?php

namespace App\Console\Commands;

use App\Models\ListingPromotion;
use Illuminate\Console\Command;

class ExpirePromotions extends Command
{
    protected $signature = 'promotions:expire';

    protected $description = 'Expire ended listing promotions and clear stale listing promotion flags.';

    public function handle(): int
    {
        $result = ListingPromotion::expireDue();

        $this->info("Expired {$result['promotions']} promotion(s) and cleared {$result['listings']} stale flag set(s).");

        return self::SUCCESS;
    }
}
