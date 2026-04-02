<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use App\Models\Bid;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_auctions' => Auction::count(),
            'active_auctions' => Auction::where('status', 'active')->count(),
            'total_revenue' => Auction::where('status', 'ended')
                ->whereNotNull('winner_id')
                ->sum('current_price'),
            'total_bids' => Bid::count(),
        ];

        $recentAuctions = Auction::with('user', 'category')
            ->latest()
            ->take(10)
            ->get();

        $recentBids = Bid::with('user', 'auction')
            ->latest()
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentAuctions', 'recentBids'));
    }
}
