<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyBidController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->get('status');

        $bids = auth()->user()->bids()
            ->with(['auction.images', 'auction.category'])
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
