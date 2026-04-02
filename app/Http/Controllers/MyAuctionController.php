<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyAuctionController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $status = $request->get('status');

        $stats = [
            'total' => $user->auctions()->count(),
            'active' => $user->auctions()->where('status', 'active')->count(),
            'revenue' => $user->auctions()
                ->where('status', 'ended')
                ->whereNotNull('winner_id')
                ->sum('current_price'),
            'total_bids' => $user->auctions()->sum('bid_count'),
        ];

        $auctions = $user->auctions()
            ->with(['images', 'category'])
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15);

        return view('my.auctions', [
            'auctions' => $auctions,
            'stats' => $stats,
            'status' => $status,
        ]);
    }
}
