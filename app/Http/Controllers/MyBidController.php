<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyBidController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status');

        // 경매별 최고 입찰만 표시
        $bids = auth()->user()->bids()
            ->with(['auction.images', 'auction.category'])
            ->whereIn('id', function ($query) {
                $query->selectRaw('MAX(id)')
                    ->from('bids')
                    ->where('user_id', auth()->id())
                    ->groupBy('auction_id');
            })
            ->when($status, function ($query) use ($status) {
                $query->whereHas('auction', function ($q) use ($status) {
                    $q->where('status', $status);
                });
            })
            ->latest()
            ->paginate(20);

        return view('my.bids', [
            'bids' => $bids,
            'status' => $status,
        ]);
    }
}
