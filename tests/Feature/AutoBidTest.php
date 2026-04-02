<?php

namespace Tests\Feature;

use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\AutoBid;
use App\Models\Bid;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AutoBidTest extends TestCase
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

    public function test_user_can_set_auto_bid(): void
    {
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('auto-bid.store', $auction), [
                'max_amount' => 200000,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('auto_bids', [
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);
    }

    public function test_auto_bid_triggers_on_new_bid(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $bidder = User::factory()->create();
        $autoBidder = User::factory()->create();

        // Set auto bid with max 200000
        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        // Manual bid at 110000
        $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 110000,
            ]);

        // Auto bid should be triggered at 120000 (110000 + 10000)
        $this->assertDatabaseHas('bids', [
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'amount' => 120000,
            'is_auto_bid' => true,
        ]);

        $auction->refresh();
        $this->assertEquals(120000, $auction->current_price);
    }

    public function test_auto_bid_deactivates_when_max_exceeded(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction([
            'current_price' => 190000,
        ]);

        $bidder = User::factory()->create();
        $previousBidder = User::factory()->create();
        $autoBidder = User::factory()->create();

        // Auto bid max 200000
        $autoBid = AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        // Create a prior bid from a different user so lastBid check passes
        Bid::factory()->create([
            'auction_id' => $auction->id,
            'user_id' => $previousBidder->id,
            'amount' => 190000,
        ]);

        // Manual bid at 200000
        $this->actingAs($bidder)
            ->post(route('bids.store', $auction), [
                'amount' => 200000,
            ]);

        // Next auto bid would need 210000 (200000 + 10000) which exceeds max
        $autoBid->refresh();
        $this->assertFalse($autoBid->is_active);

        // No auto bid should be placed
        $this->assertDatabaseMissing('bids', [
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'is_auto_bid' => true,
        ]);
    }

    public function test_auto_bid_skips_when_already_highest(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $autoBidder = User::factory()->create();

        // Auto bid set
        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $autoBidder->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        // The auto bidder places a manual bid
        $this->actingAs($autoBidder)
            ->post(route('bids.store', $auction), [
                'amount' => 110000,
            ]);

        // No duplicate auto bid should exist (auto bidder is already highest)
        $autoBids = Bid::where('auction_id', $auction->id)
            ->where('is_auto_bid', true)
            ->count();

        $this->assertEquals(0, $autoBids);
    }

    public function test_user_can_cancel_auto_bid(): void
    {
        $auction = $this->createActiveAuction();
        $user = User::factory()->create();

        AutoBid::create([
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'max_amount' => 200000,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->delete(route('auto-bid.destroy', $auction));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('auto_bids', [
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'is_active' => false,
        ]);
    }
}
