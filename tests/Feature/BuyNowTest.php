<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\User;
use App\Notifications\AuctionSoldNotification;
use App\Notifications\AuctionWonNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BuyNowTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveAuction(array $overrides = []): Auction
    {
        $auction = Auction::factory()->create(array_merge([
            'status' => 'active',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'buy_now_price' => 500000,
            'ends_at' => now()->addHours(2),
        ], $overrides));

        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'images/test.jpg',
            'sort_order' => 0,
        ]);

        return $auction;
    }

    public function test_user_can_buy_now(): void
    {
        Notification::fake();
        Event::fake();

        $auction = $this->createActiveAuction();
        $buyer = User::factory()->create();

        $response = $this->actingAs($buyer)
            ->post(route('buy-now.store', $auction));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $auction->refresh();
        $this->assertEquals('ended', $auction->status);
        $this->assertEquals($buyer->id, $auction->winner_id);
        $this->assertEquals(500000, $auction->current_price);

        Notification::assertSentTo($buyer, AuctionWonNotification::class);
        Notification::assertSentTo($auction->user, AuctionSoldNotification::class);
    }

    public function test_cannot_buy_now_without_price(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction([
            'buy_now_price' => null,
        ]);
        $buyer = User::factory()->create();

        $response = $this->actingAs($buyer)
            ->post(route('buy-now.store', $auction));

        $response->assertSessionHasErrors('auction');
        $this->assertNotEquals('ended', $auction->fresh()->status);
    }

    public function test_cannot_buy_own_auction(): void
    {
        Event::fake();

        $auction = $this->createActiveAuction();
        $seller = $auction->user;

        $response = $this->actingAs($seller)
            ->post(route('buy-now.store', $auction));

        $response->assertSessionHasErrors('auction');
        $this->assertNotEquals('ended', $auction->fresh()->status);
    }
}
