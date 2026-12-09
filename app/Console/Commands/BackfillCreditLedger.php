<?php

namespace App\Console\Commands;

use App\Models\CreditTransaction;
use App\Models\CreditWallet;
use Illuminate\Console\Command;

class BackfillCreditLedger extends Command
{
    protected $signature = 'credits:backfill-ledger';

    protected $description = 'Create opening balance ledger entries for wallets with a positive balance but no transactions.';

    public function handle(): int
    {
        $count = 0;

        CreditWallet::where('balance', '>', 0)
            ->whereDoesntHave('transactions')
            ->chunkById(100, function ($wallets) use (&$count) {
                foreach ($wallets as $wallet) {
                    CreditTransaction::create([
                        'wallet_id' => $wallet->id,
                        'user_id' => $wallet->user_id,
                        'type' => 'bonus',
                        'amount' => $wallet->balance,
                        'balance_after' => $wallet->balance,
                        'description' => 'Opening balance (backfilled)',
                    ]);

                    $count++;
                }
            });

        $this->info("Backfilled {$count} credit ledger entr".($count === 1 ? 'y' : 'ies').'.');

        return self::SUCCESS;
    }
}
