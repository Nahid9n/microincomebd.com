<?php

namespace App\Console\Commands;

use App\Services\Ledger\LedgerService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MarketplaceReconcile extends Command
{
    protected $signature = 'marketplace:reconcile';

    protected $description = 'Check that balances match the ledger';

    public function handle(LedgerService $ledger): int
    {
        $problems = $ledger->reconcile();
        foreach ($problems as $problem) {
            $this->error($problem);
            Log::critical($problem);
        }
        if (! $problems) {
            $this->info('Ledger is consistent.');
        }

        return $problems ? self::FAILURE : self::SUCCESS;
    }
}
