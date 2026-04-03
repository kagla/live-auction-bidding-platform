<?php

namespace App\Http\Controllers;

use App\Events\AuctionEnded;
use App\Events\AuctionExtended;
use App\Events\BidPlaced;
use App\Models\Auction;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BidController extends Controller
{
    public function store(Request $request, Auction $auction): RedirectResponse
    {
        $minAmount = bcadd($auction->current_price, $auction->bid_increment, 2);

        $request->validate([
            'amount' => ['required', 'numeric', 'min:' . $minAmount],
        ], [
            'amount.min' => '입찰 금액은 최소 ' . number_format($minAmount) . '원 이상이어야 합니다.',
        ]);

        if (!$auction->isActive()) {
            return back()->withErrors(['auction' => '이 경매는 현재 입찰할 수 없는 상태입니다.']);
        }

        if ($auction->user_id === auth()->id()) {
            return back()->withErrors(['auction' => '본인의 경매에는 입찰할 수 없습니다.']);
        }

        $lastBid = $auction->bids()->latest()->first();
        if ($lastBid && $lastBid->user_id === auth()->id()) {
            $msg = $lastBid->is_auto_bid
                ? '자동 입찰로 현재 최고가(₩' . number_format($lastBid->amount) . ')를 보유 중입니다. 추가 입찰이 필요하지 않습니다.'
                : '이미 최고 입찰자입니다. 현재가: ₩' . number_format($lastBid->amount);
            return back()->withErrors(['auction' => $msg]);
        }

        // 입찰 금액이 즉시구매가 이상이면 즉시구매 처리
        if ($auction->buy_now_price && $request->amount >= $auction->buy_now_price) {
            DB::transaction(function () use ($request, $auction) {
                $auction = Auction::lockForUpdate()->find($auction->id);

                $auction->bids()->create([
                    'user_id' => auth()->id(),
                    'amount' => $auction->buy_now_price,
                ]);

                $auction->update([
                    'status' => 'ended',
                    'winner_id' => auth()->id(),
                    'current_price' => $auction->buy_now_price,
                    'bid_count' => $auction->bid_count + 1,
                ]);
            });

            $auction->refresh();
            auth()->user()->notify(new AuctionWonNotification($auction));
            $auction->user->notify(new AuctionSoldNotification($auction, auth()->user()));
            broadcast(new AuctionEnded($auction));

            return redirect()->to(route('auctions.show', $auction) . '?tab=history')->with('success', '즉시구매가에 도달하여 낙찰되었습니다!');
        }

        DB::transaction(function () use ($request, $auction) {
            $auction = Auction::lockForUpdate()->find($auction->id);

            $bid = $auction->bids()->create([
                'user_id' => auth()->id(),
                'amount' => $request->amount,
            ]);

            $auction->update([
                'current_price' => $request->amount,
                'bid_count' => $auction->bid_count + 1,
            ]);

            if ($auction->ends_at->diffInMinutes(now(), false) > -5) {
                $auction->update([
                    'ends_at' => $auction->ends_at->addMinutes(5),
                ]);
                broadcast(new AuctionExtended($auction));
            }

            broadcast(new BidPlaced($auction, $bid))->toOthers();
        });

        app(\App\Services\AutoBidService::class)->trigger($auction->fresh());

        return redirect()->to(route('auctions.show', $auction) . '?tab=history')->with('success', '입찰이 완료되었습니다!');
    }
}
