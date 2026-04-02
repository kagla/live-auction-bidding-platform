<?php

namespace Tests\Feature;

use App\Events\AuctionExtended;
use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class BidTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveAuction(array $overrides = []): Auction
    {
        $auction = Auction::factory()->create(array_merge([
            'status' => 'active',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'ends_at' => now()->addHours(2),
        ], $overrides));

        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'images/test.jpg',
            'sort_order' => 0,
        ]);

        return $auction;
    }

    public function test_user_can_place_bid(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $bidder = User::factory()->create();

        $response = $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 110000,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('bids', [
            'auction_id' => $auction->id,
            'user_id' => $bidder->id,
            'amount' => 110000,
        ]);

        $auction->refresh();
        $this->assertEquals(110000, $auction->current_price);
        $this->assertEquals(1, $auction->bid_count);
    }

    public function test_bid_must_meet_minimum_amount(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $bidder = User::factory()->create();

        $response = $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 105000,
            ]);

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseMissing('bids', [
            'auction_id' => $auction->id,
        ]);
    }

    public function test_cannot_bid_on_own_auction(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $seller = $auction->user;

        $response = $this->actingAs($seller)
            ->post(route('bids.store', $auction), [
                'amount' => 110000,
            ]);

        $response->assertSessionHasErrors('auction');
        $this->assertDatabaseMissing('bids', [
            'auction_id' => $auction->id,
        ]);
    }

    public function test_cannot_rebid_when_already_highest(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $bidder = User::factory()->create();

        Bid::factory()->create([
            'auction_id' => $auction->id,
            'user_id' => $bidder->id,
            'amount' => 110000,
        ]);

        $auction->update(['current_price' => 110000, 'bid_count' => 1]);

        $response = $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 120000,
            ]);

        $response->assertSessionHasErrors('auction');
    }

    public function test_bid_extends_auction_when_ending_soon(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction([
            'ends_at' => now()->addMinutes(3),
        ]);
        $bidder = User::factory()->create();

        $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 110000,
            ]);

        $auction->refresh();
        $this->assertTrue($auction->ends_at->gt(now()->addMinutes(5)));

        Event::assertDispatched(AuctionExtended::class);
    }

    public function test_cannot_bid_on_ended_auction(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction([
            'status' => 'ended',
            'ends_at' => now()->subHour(),
        ]);
        $bidder = User::factory()->create();

        $response = $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 110000,
            ]);

        $response->assertSessionHasErrors('auction');
    }

    public function test_guest_cannot_bid(): void
    {
        $auction = $this->createActiveAuction();

        $response = $this->post(route('bids.store', $auction), [
            'amount' => 110000,
        ]);

        $response->assertRedirect(route('login'));
    }
}
