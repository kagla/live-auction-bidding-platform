<?php

namespace App\Services;

use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\AutoBid;
use Illuminate\Support\Facades\DB;

class AutoBidService
{
    public function trigger(Auction $auction): void
    {
        $lastBid = $auction->bids()->latest()->first();

        if (!$lastBid) {
            return;
        }

        $nextAmount = bcadd($auction->current_price, $auction->bid_increment, 2);

        $autoBid = AutoBid::where('auction_id', $auction->id)
            ->where('is_active', true)
            ->where('user_id', '!=', $lastBid->user_id)
            ->where('max_amount', '>=', $nextAmount)
            ->orderByDesc('max_amount')
            ->first();

        if (!$autoBid) {
            AutoBid::where('auction_id', $auction->id)
                ->where('is_active', true)
                ->where('max_amount', '<', $nextAmount)
                ->update(['is_active' => false]);

            return;
        }

        DB::transaction(function () use ($auction, $autoBid, $nextAmount) {
            $auction = Auction::lockForUpdate()->find($auction->id);

            $bid = $auction->bids()->create([
                'user_id' => $autoBid->user_id,
                'amount' => $nextAmount,
                'is_auto_bid' => true,
            ]);

            $auction->update([
                'current_price' => $nextAmount,
                'bid_count' => $auction->bid_count + 1,
            ]);

            broadcast(new BidPlaced($auction, $bid));

            $nextNextAmount = bcadd($nextAmount, $auction->bid_increment, 2);
            if ($autoBid->max_amount < $nextNextAmount) {
                $autoBid->update(['is_active' => false]);
            }
        });
    }
}
