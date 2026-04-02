<?php

namespace Tests\Feature;

use App\Console\Commands\ActivatePendingAuctions;
use App\Console\Commands\CloseExpiredAuctions;
use App\Events\AuctionEnded;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuctionSchedulerTest extends TestCase
{
    use RefreshDatabase;

    public function test_close_expired_auctions_sets_winner(): void
    {
        Notification::fake();
        Event::fake([AuctionEnded::class]);

        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $auction = Auction::factory()->create([
            'user_id' => $seller->id,
            'status' => 'active',
            'ends_at' => now()->subMinute(),
            'current_price' => 50000,
        ]);

        $bid = Bid::factory()->create([
            'auction_id' => $auction->id,
            'user_id' => $bidder->id,
            'amount' => 50000,
        ]);

        $this->artisan('auctions:close-expired')->assertSuccessful();

        $auction->refresh();

        $this->assertEquals('ended', $auction->status);
        $this->assertEquals($bidder->id, $auction->winner_id);

        Notification::assertSentTo($bidder, AuctionWonNotification::class);
        Notification::assertSentTo($seller, AuctionSoldNotification::class);
        Event::assertDispatched(AuctionEnded::class);
    }

    public function test_close_expired_auctions_with_no_bids(): void
    {
        Notification::fake();
        Event::fake([AuctionEnded::class]);

        $auction = Auction::factory()->create([
            'status' => 'active',
            'ends_at' => now()->subMinute(),
        ]);

        $this->artisan('auctions:close-expired')->assertSuccessful();

        $auction->refresh();

        $this->assertEquals('ended', $auction->status);
        $this->assertNull($auction->winner_id);

        Notification::assertNothingSent();
        Event::assertDispatched(AuctionEnded::class);
    }

    public function test_activate_pending_auctions(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'pending',
            'starts_at' => now()->subMinute(),
        ]);

        $this->artisan('auctions:activate-pending')->assertSuccessful();

        $auction->refresh();

        $this->assertEquals('active', $auction->status);
    }

    public function test_does_not_activate_future_auctions(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'pending',
            'starts_at' => now()->addHour(),
        ]);

        $this->artisan('auctions:activate-pending')->assertSuccessful();

        $auction->refresh();

        $this->assertEquals('pending', $auction->status);
    }
}
