<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAuctionRequest;
use App\Jobs\ResizeAuctionImage;
use App\Models\Auction;
use App\Models\AuctionViewer;
use App\Models\Category;
use Illuminate\Http\Request;

class AuctionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'active');

        $query = Auction::with(['images', 'category', 'user'])
            ->where('status', $status);

        if ($request->filled('category')) {
            $query->where('category_id', $request->input('category'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $query->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
              ->orderBy('ends_at', 'asc');

        $auctions = $query->paginate(15)->withQueryString();

        $categories = Category::active()->orderBy('sort_order')->get();

        return view('auctions.index', compact('auctions', 'categories', 'status'));
    }

    public function create()
    {
        $categories = Category::active()->orderBy('sort_order')->get();

        return view('auctions.create', compact('categories'));
    }

    public function store(StoreAuctionRequest $request)
    {
        $auction = $request->user()->auctions()->create([
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'starting_price' => $request->starting_price,
            'current_price' => $request->starting_price,
            'buy_now_price' => $request->buy_now_price,
            'bid_increment' => $request->bid_increment,
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
            'status' => 'pending',
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('auctions', 'public');
                $auction->images()->create([
                    'path' => $path,
                    'sort_order' => $index,
                ]);
                ResizeAuctionImage::dispatch($path);
            }
        }

        return redirect()->route('auctions.show', $auction)
            ->with('success', '경매가 성공적으로 등록되었습니다.');
    }

    public function show(Auction $auction)
    {
        $auction->load(['images', 'category', 'user', 'bids.user', 'questions.user']);

        // Track viewer
        if (auth()->check()) {
            AuctionViewer::updateOrCreate(
                [
                    'auction_id' => $auction->id,
                    'user_id' => auth()->id(),
                ],
                [
                    'last_seen_at' => now(),
                ],
            );
        }

        $viewerCount = AuctionViewer::where('auction_id', $auction->id)
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->count();

        return view('auctions.show', compact('auction', 'viewerCount'));
    }

    public function edit(Auction $auction)
    {
        if ($auction->user_id !== auth()->id() || $auction->status !== 'pending') {
            abort(403);
        }

        $categories = Category::active()->orderBy('sort_order')->get();

        return view('auctions.edit', compact('auction', 'categories'));
    }

    public function update(StoreAuctionRequest $request, Auction $auction)
    {
        if ($auction->user_id !== auth()->id() || $auction->status !== 'pending') {
            abort(403);
        }

        $auction->update([
            'category_id' => $request->category_id,
            'title' => $request->title,
            'description' => $request->description,
            'starting_price' => $request->starting_price,
            'current_price' => $request->starting_price,
            'buy_now_price' => $request->buy_now_price,
            'bid_increment' => $request->bid_increment,
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {
                $path = $image->store('auctions', 'public');
                $auction->images()->create([
                    'path' => $path,
                    'sort_order' => $auction->images()->count() + $index,
                ]);
                ResizeAuctionImage::dispatch($path);
            }
        }

        return redirect()->route('auctions.show', $auction)
            ->with('success', '경매가 성공적으로 수정되었습니다.');
    }
}
