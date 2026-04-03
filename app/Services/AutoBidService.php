<?php

namespace App\Services;

use App\Events\AuctionEnded;
use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\AutoBid;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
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

        // max_amount가 nextAmount 미만인 모든 자동입찰 비활성화
        AutoBid::where('auction_id', $auction->id)
            ->where('is_active', true)
            ->where('max_amount', '<', $nextAmount)
            ->update(['is_active' => false]);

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

        // 즉시구매가에 도달하면 즉시구매 처리
        if ($auction->buy_now_price && $nextAmount >= $auction->buy_now_price) {
            DB::transaction(function () use ($auction, $autoBid) {
                $auction = Auction::lockForUpdate()->find($auction->id);

                $auction->bids()->create([
                    'user_id' => $autoBid->user_id,
                    'amount' => $auction->buy_now_price,
                    'is_auto_bid' => true,
                ]);

                $auction->update([
                    'status' => 'ended',
                    'winner_id' => $autoBid->user_id,
                    'current_price' => $auction->buy_now_price,
                    'bid_count' => $auction->bid_count + 1,
                ]);

                $autoBid->update(['is_active' => false]);
            });

            $auction->refresh();
            $auction->winner->notify(new AuctionWonNotification($auction));
            $auction->user->notify(new AuctionSoldNotification($auction, $auction->winner));
            broadcast(new AuctionEnded($auction));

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
