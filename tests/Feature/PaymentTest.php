<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private function createEndedAuctionWithWinner(): array
    {
        $winner = User::factory()->create();
        $auction = Auction::factory()->create([
            'status' => 'ended',
            'current_price' => 500000,
            'ends_at' => now()->subHour(),
            'winner_id' => $winner->id,
        ]);

        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'images/test.jpg',
            'sort_order' => 0,
        ]);

        return [$auction, $winner];
    }

    public function test_winner_can_access_checkout(): void
    {
        [$auction, $winner] = $this->createEndedAuctionWithWinner();

        $response = $this->actingAs($winner)
            ->get(route('payments.checkout', $auction));

        $response->assertStatus(200);
    }

    public function test_non_winner_cannot_access_checkout(): void
    {
        [$auction, $winner] = $this->createEndedAuctionWithWinner();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($otherUser)
            ->get(route('payments.checkout', $auction));

        $response->assertStatus(403);
    }

    public function test_payment_callback_updates_status(): void
    {
        [$auction, $winner] = $this->createEndedAuctionWithWinner();

        $payment = Payment::create([
            'auction_id' => $auction->id,
            'user_id' => $winner->id,
            'amount' => $auction->current_price,
            'status' => 'pending',
        ]);

        $response = $this->post(route('payments.callback'), [
            'MOID' => $payment->id,
            'resultCode' => '0000',
            'TID' => 'TEST_TID_12345',
        ]);

        $response->assertJson(['status' => 'success']);

        $payment->refresh();
        $this->assertEquals('paid', $payment->status);
        $this->assertEquals('TEST_TID_12345', $payment->pg_tid);
        $this->assertNotNull($payment->paid_at);
    }

    public function test_duplicate_callback_is_ignored(): void
    {
        [$auction, $winner] = $this->createEndedAuctionWithWinner();

        $payment = Payment::create([
            'auction_id' => $auction->id,
            'user_id' => $winner->id,
            'amount' => $auction->current_price,
            'status' => 'paid',
            'pg_tid' => 'ORIGINAL_TID',
            'paid_at' => now(),
        ]);

        $response = $this->post(route('payments.callback'), [
            'MOID' => $payment->id,
            'resultCode' => '0000',
            'TID' => 'NEW_TID_99999',
        ]);

        $response->assertJson(['status' => 'already_paid']);

        $payment->refresh();
        $this->assertEquals('ORIGINAL_TID', $payment->pg_tid);
    }
}
