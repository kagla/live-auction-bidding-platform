<?php

namespace App\Http\Controllers;

use App\Events\AuctionExtended;
use App\Events\BidPlaced;
use App\Models\Auction;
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
            return back()->withErrors(['auction' => '이미 최고 입찰자입니다.']);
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

        return back()->with('success', '입찰이 완료되었습니다!');
    }
}
