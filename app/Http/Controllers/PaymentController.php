<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function checkout(Auction $auction)
    {
        if ($auction->winner_id !== auth()->id()) {
            abort(403);
        }

        $payment = Payment::firstOrCreate(
            [
                'auction_id' => $auction->id,
                'user_id' => auth()->id(),
            ],
            [
                'amount' => $auction->current_price,
                'status' => 'pending',
            ]
        );

        if ($payment->status === 'paid') {
            return redirect()->route('auctions.show', $auction)
                ->with('success', '이미 결제가 완료되었습니다.');
        }

        return view('payments.checkout', compact('auction', 'payment'));
    }

    public function process(Request $request, Auction $auction)
    {
        // Future 이니시스 integration
        return view('payments.checkout', [
            'auction' => $auction,
            'payment' => Payment::where('auction_id', $auction->id)
                ->where('user_id', auth()->id())
                ->firstOrFail(),
        ]);
    }

    public function callback(Request $request)
    {
        $payment = Payment::findOrFail($request->input('MOID'));

        if ($payment->status === 'paid') {
            return response()->json(['status' => 'already_paid']);
        }

        if ($request->input('resultCode') === '0000') {
            $payment->update([
                'status' => 'paid',
                'pg_tid' => $request->input('TID'),
                'paid_at' => now(),
            ]);

            return response()->json(['status' => 'success']);
        }

        $payment->update(['status' => 'failed']);

        return response()->json(['status' => 'failed']);
    }

    public function myPayments()
    {
        $payments = Payment::where('user_id', auth()->id())
            ->with('auction')
            ->latest()
            ->paginate(20);

        return view('my.payments', compact('payments'));
    }
}
