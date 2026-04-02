<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\Bid;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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

    public function test_authenticated_user_can_create_auction(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = Category::factory()->create();

        $response = $this->actingAs($user)->post(route('auctions.store'), [
            'title' => '테스트 경매',
            'description' => '테스트 설명입니다.',
            'images' => [
                UploadedFile::fake()->image('photo.jpg', 800, 600),
            ],
            'category_id' => $category->id,
            'starting_price' => 10000,
            'buy_now_price' => 50000,
            'bid_increment' => 1000,
            'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
            'ends_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]);

        $auction = Auction::where('title', '테스트 경매')->first();
        $this->assertNotNull($auction);

        $response->assertRedirect(route('auctions.show', $auction));
        $this->assertEquals('pending', $auction->status);
        $this->assertEquals(10000, $auction->current_price);
        $this->assertEquals($user->id, $auction->user_id);
        $this->assertCount(1, $auction->images);
    }

    public function test_guest_cannot_create_auction(): void
    {
        $response = $this->get(route('auctions.create'));
        $response->assertRedirect(route('login'));

        $response = $this->post(route('auctions.store'), []);
        $response->assertRedirect(route('login'));
    }

    public function test_auction_requires_valid_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('auctions.store'), []);

        $response->assertSessionHasErrors([
            'title',
            'description',
            'images',
            'category_id',
            'starting_price',
            'bid_increment',
            'starts_at',
            'ends_at',
        ]);
    }

    public function test_auction_index_shows_active_auctions(): void
    {
        $auction = Auction::factory()->create([
            'status' => 'active',
            'title' => '활성 경매 상품',
        ]);
        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'auctions/test.jpg',
            'sort_order' => 0,
        ]);

        $response = $this->get(route('auctions.index'));

        $response->assertStatus(200);
        $response->assertSee('활성 경매 상품');
    }

    public function test_auction_index_filters_by_status(): void
    {
        Auction::factory()->create([
            'status' => 'active',
            'title' => '진행중 경매',
        ]);
        Auction::factory()->create([
            'status' => 'pending',
            'title' => '대기중 경매',
        ]);

        $response = $this->get(route('auctions.index', ['status' => 'pending']));

        $response->assertStatus(200);
        $response->assertSee('대기중 경매');
        $response->assertDontSee('진행중 경매');
    }

    public function test_auction_show_displays_details(): void
    {
        $auction = Auction::factory()->create([
            'title' => '상세 경매 상품',
            'description' => '이것은 상세 설명입니다.',
        ]);
        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'auctions/test.jpg',
            'sort_order' => 0,
        ]);

        $response = $this->get(route('auctions.show', $auction));

        $response->assertStatus(200);
        $response->assertSee('상세 경매 상품');
        $response->assertSee('이것은 상세 설명입니다.');
    }
}
