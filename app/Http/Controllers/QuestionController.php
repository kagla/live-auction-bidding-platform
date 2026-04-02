<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\AuctionQuestion;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    public function store(Request $request, Auction $auction)
    {
        $request->validate([
            'question' => 'required|max:1000',
        ]);

        $auction->questions()->create([
            'user_id' => $request->user()->id,
            'question' => $request->question,
        ]);

        return redirect()->back()->with('success', '질문이 등록되었습니다.');
    }

    public function answer(Request $request, AuctionQuestion $auctionQuestion)
    {
        $auction = $auctionQuestion->auction;

        if ($auction->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'answer' => 'required|max:1000',
        ]);

        $auctionQuestion->update([
            'answer' => $request->answer,
            'answered_at' => now(),
        ]);

        return redirect()->back()->with('success', '답변이 등록되었습니다.');
    }
}
