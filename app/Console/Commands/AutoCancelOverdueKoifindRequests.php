<?php

namespace App\Console\Commands;

use App\Services\KoifindWorkflowService;
use Illuminate\Console\Command;

class AutoCancelOverdueKoifindRequests extends Command
{
    protected $signature = 'koifind:auto-cancel-overdue';

    protected $description = 'Cancel assigned KoiFind requests whose accepted completion date has passed.';

    public function handle(KoifindWorkflowService $workflow): int
    {
        $count = $workflow->autoCancelOverdue();

        $this->info("Cancelled {$count} overdue KoiFind request(s).");

        return self::SUCCESS;
    }
}
