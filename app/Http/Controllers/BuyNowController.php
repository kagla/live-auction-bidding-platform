<?php

namespace App\Http\Controllers;

use App\Events\AuctionEnded;
use App\Models\Auction;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class BuyNowController extends Controller
{
    public function store(Auction $auction): RedirectResponse
    {
        if (!$auction->buy_now_price) {
            return back()->withErrors(['auction' => '즉시 구매가가 설정되지 않은 경매입니다.']);
        }

        if (!$auction->isActive()) {
            return back()->withErrors(['auction' => '이 경매는 현재 즉시 구매할 수 없는 상태입니다.']);
        }

        if ($auction->user_id === auth()->id()) {
            return back()->withErrors(['auction' => '본인의 경매는 즉시 구매할 수 없습니다.']);
        }

        DB::transaction(function () use ($auction) {
            $auction = Auction::lockForUpdate()->find($auction->id);

            $auction->update([
                'status' => 'ended',
                'winner_id' => auth()->id(),
                'current_price' => $auction->buy_now_price,
            ]);

            $auction->bids()->create([
                'user_id' => auth()->id(),
                'amount' => $auction->buy_now_price,
            ]);
        });

        $auction->refresh();
        $winner = auth()->user();

        $winner->notify(new AuctionWonNotification($auction));
        $auction->user->notify(new AuctionSoldNotification($auction, $winner));

        broadcast(new AuctionEnded($auction));

        return back()->with('success', '즉시 구매가 완료되었습니다!');
    }
}
