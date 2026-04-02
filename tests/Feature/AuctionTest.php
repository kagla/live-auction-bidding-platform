<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuctionTest extends TestCase
{
    use RefreshDatabase;

    public function test_auction_belongs_to_user_and_category(): void
    {
        $auction = Auction::factory()->create();

        $this->assertInstanceOf(User::class, $auction->user);
        $this->assertInstanceOf(Category::class, $auction->category);
    }

    public function test_auction_has_many_images(): void
    {
        $auction = Auction::factory()->create();
        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'images/test.jpg',
            'sort_order' => 0,
        ]);

        $this->assertCount(1, $auction->images);
        $this->assertInstanceOf(AuctionImage::class, $auction->images->first());
    }

    public function test_auction_has_many_bids(): void
    {
        $auction = Auction::factory()->create();
        Bid::factory()->create(['auction_id' => $auction->id]);

        $this->assertCount(1, $auction->bids);
        $this->assertInstanceOf(Bid::class, $auction->bids->first());
    }

    public function test_auction_is_active(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'active',
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
        ]);

        $this->assertTrue($auction->isActive());
    }

    public function test_ended_auction_is_not_active(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'ended',
            'starts_at' => now()->subHours(2),
            'ends_at' => now()->subHour(),
        ]);

        $this->assertFalse($auction->isActive());
    }

    public function test_user_has_many_auctions(): void
    {
        $user = User::factory()->create();
        Auction::factory()->count(3)->create(['user_id' => $user->id]);

        $this->assertCount(3, $user->auctions);
    }
}
