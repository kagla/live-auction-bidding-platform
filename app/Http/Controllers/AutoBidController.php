<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAutoBidRequest;
use App\Models\Auction;
use App\Models\AutoBid;
use Illuminate\Http\RedirectResponse;

class AutoBidController extends Controller
{
    public function store(StoreAutoBidRequest $request, Auction $auction): RedirectResponse
    {
        if (!$auction->isActive()) {
            return back()->withErrors(['auction' => '이 경매는 현재 자동 입찰을 설정할 수 없는 상태입니다.']);
        }

        AutoBid::updateOrCreate(
            [
                'auction_id' => $auction->id,
                'user_id' => auth()->id(),
            ],
            [
                'max_amount' => $request->max_amount,
                'is_active' => true,
            ]
        );

        return back()->with('success', '자동 입찰이 설정되었습니다.');
    }

    public function destroy(Auction $auction): RedirectResponse
    {
        AutoBid::where('auction_id', $auction->id)
            ->where('user_id', auth()->id())
            ->update(['is_active' => false]);

        return back()->with('success', '자동 입찰이 취소되었습니다.');
    }
}
