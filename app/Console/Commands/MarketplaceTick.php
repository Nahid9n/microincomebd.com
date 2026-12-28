<?php

namespace App\Console\Commands;

use App\Services\Submissions\SubmissionService;
use Illuminate\Console\Command;

class MarketplaceTick extends Command
{
    protected $signature = 'marketplace:tick';

    protected $description = 'Expire claims, auto-approve, release earnings and close expired jobs';

    public function handle(SubmissionService $work): int
    {
        $work->tick();

        return self::SUCCESS;
    }
}
