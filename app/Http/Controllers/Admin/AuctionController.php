<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Auction;
use Illuminate\Http\Request;

class AuctionController extends Controller
{
    public function index(Request $request)
    {
        $query = Auction::with('user', 'category')
            ->withCount('bids');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $auctions = $query->latest()->paginate(20);

        return view('admin.auctions.index', compact('auctions'));
    }

    public function suspend(Auction $auction)
    {
        $auction->update(['status' => 'ended']);

        return redirect()->route('admin.auctions.index')
            ->with('success', '경매가 중단되었습니다.');
    }

    public function destroy(Auction $auction)
    {
        $auction->delete();

        return redirect()->route('admin.auctions.index')
            ->with('success', '경매가 삭제되었습니다.');
    }
}
