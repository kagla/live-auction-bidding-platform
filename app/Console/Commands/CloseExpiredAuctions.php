<?php

namespace App\Console\Commands;

use App\Events\AuctionEnded;
use App\Models\Auction;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Console\Command;

class CloseExpiredAuctions extends Command
{
    protected $signature = 'auctions:close-expired';

    protected $description = 'Close auctions that have passed their end time';

    public function handle(): int
    {
        $auctions = Auction::where('status', 'active')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($auctions as $auction) {
            $highestBid = $auction->bids()->orderByDesc('amount')->first();

            if ($highestBid) {
                $auction->update([
                    'status' => 'ended',
                    'winner_id' => $highestBid->user_id,
                ]);

                $winner = $highestBid->user;
                $winner->notify(new AuctionWonNotification($auction));
                $auction->user->notify(new AuctionSoldNotification($auction, $winner));
            } else {
                $auction->update([
                    'status' => 'ended',
                ]);
            }

            AuctionEnded::dispatch($auction);
        }

        $this->info("Closed {$auctions->count()} expired auction(s).");

        return self::SUCCESS;
    }
}
