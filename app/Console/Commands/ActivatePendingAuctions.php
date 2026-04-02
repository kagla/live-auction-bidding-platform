<?php

namespace App\Console\Commands;

use App\Models\Auction;
use Illuminate\Console\Command;

class ActivatePendingAuctions extends Command
{
    protected $signature = 'auctions:activate-pending';

    protected $description = 'Activate auctions that have reached their start time';

    public function handle(): int
    {
        $count = Auction::where('status', 'pending')
            ->where('starts_at', '<=', now())
            ->update(['status' => 'active']);

        $this->info("Activated {$count} pending auction(s).");

        return self::SUCCESS;
    }
}
