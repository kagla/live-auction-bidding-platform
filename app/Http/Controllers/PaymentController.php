<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PaymentController extends Controller
{
    private const TEST_MID = 'INIpayTest';
    private const TEST_SIGN_KEY = 'SU5JTElURV9UUklQTEVERVNfS0VZU1RS';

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
            return redirect()->route('payments.detail', $auction);
        }

        $timestamp = now()->format('YmdHis');
        $oid = 'BIDWAR_' . $payment->id . '_' . $timestamp;
        $price = (int) $payment->amount;
        $mKey = hash('sha256', self::TEST_SIGN_KEY);
        $signature = hash('sha256', "oid={$oid}&price={$price}&timestamp={$timestamp}");

        return view('payments.checkout', [
            'auction' => $auction,
            'payment' => $payment,
            'mid' => self::TEST_MID,
            'oid' => $oid,
            'price' => $price,
            'timestamp' => $timestamp,
            'mKey' => $mKey,
            'signature' => $signature,
            'returnUrl' => route('payments.return', $auction),
            'closeUrl' => route('payments.checkout', $auction),
        ]);
    }

    /**
     * 이니시스 returnUrl — overlay 모드에서는 현재 페이지가 이동됨.
     * 세션 없이 승인 처리 후 HTTP redirect로 세션 복원.
     */
    public function handleReturn(Request $request, Auction $auction)
    {
        $payment = Payment::where('auction_id', $auction->id)
            ->where('status', 'pending')
            ->first();

        $resultCode = $request->input('resultCode');
        $authToken = $request->input('authToken');
        $authUrl = $request->input('authUrl');

        $success = false;

        if ($payment && $resultCode === '0000' && $authToken && $authUrl) {
            try {
                $timestamp = now()->format('YmdHis');
                $response = Http::asForm()->post($authUrl, [
                    'mid' => self::TEST_MID,
                    'authToken' => $authToken,
                    'timestamp' => $timestamp,
                    'signature' => hash('sha256', "authToken={$authToken}&timestamp={$timestamp}"),
                    'charset' => 'UTF-8',
                    'format' => 'JSON',
                ]);

                $result = $response->json();

                if (($result['resultCode'] ?? '') === '0000') {
                    $payment->update([
                        'status' => 'paid',
                        'pg_tid' => $result['tid'] ?? $authToken,
                        'paid_at' => now(),
                    ]);
                    $success = true;
                } else {
                    $payment->update(['status' => 'failed']);
                }
            } catch (\Exception $e) {
                // 승인 실패
            }
        }

        // 결제 상세 페이지로 이동 (세션 미들웨어 제외 상태라 세션 쿠키 미영향)
        return response(
            '<!DOCTYPE html><html><head><meta charset="UTF-8">'
            . '<script>window.location.href="' . route('payments.detail', $auction) . '";</script>'
            . '<noscript><meta http-equiv="refresh" content="0;url=' . route('payments.detail', $auction) . '"></noscript>'
            . '</head><body></body></html>', 200
        );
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

    public function status(Auction $auction)
    {
        $payment = Payment::where('auction_id', $auction->id)
            ->where('user_id', auth()->id())
            ->first();

        return response()->json([
            'status' => $payment?->status ?? 'pending',
        ]);
    }

    public function detail(Auction $auction)
    {
        $payment = Payment::where('auction_id', $auction->id)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $auction->load(['user', 'category', 'images']);

        return view('payments.detail', compact('auction', 'payment'));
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
