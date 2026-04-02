<?php

namespace Tests\Feature;

use App\Models\Auction;
use App\Models\AuctionImage;
use App\Models\AuctionQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionTest extends TestCase
{
    use RefreshDatabase;

    private function createAuctionWithImage(array $overrides = []): Auction
    {
        $auction = Auction::factory()->create(array_merge([
            'status' => 'active',
            'ends_at' => now()->addHours(2),
        ], $overrides));

        AuctionImage::create([
            'auction_id' => $auction->id,
            'path' => 'auctions/test.jpg',
            'sort_order' => 0,
        ]);

        return $auction;
    }

    public function test_user_can_ask_question(): void
    {
        $user = User::factory()->create();
        $auction = $this->createAuctionWithImage();

        $response = $this->actingAs($user)->post(route('questions.store', $auction), [
            'question' => '이 상품의 사이즈는 어떻게 되나요?',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('auction_questions', [
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'question' => '이 상품의 사이즈는 어떻게 되나요?',
        ]);
    }

    public function test_seller_can_answer_question(): void
    {
        $seller = User::factory()->create();
        $auction = $this->createAuctionWithImage(['user_id' => $seller->id]);
        $question = AuctionQuestion::create([
            'auction_id' => $auction->id,
            'user_id' => User::factory()->create()->id,
            'question' => '질문입니다.',
        ]);

        $response = $this->actingAs($seller)->post(route('questions.answer', $question), [
            'answer' => '답변입니다.',
        ]);

        $response->assertRedirect();
        $question->refresh();
        $this->assertEquals('답변입니다.', $question->answer);
        $this->assertNotNull($question->answered_at);
    }

    public function test_non_seller_cannot_answer(): void
    {
        $seller = User::factory()->create();
        $otherUser = User::factory()->create();
        $auction = $this->createAuctionWithImage(['user_id' => $seller->id]);
        $question = AuctionQuestion::create([
            'auction_id' => $auction->id,
            'user_id' => User::factory()->create()->id,
            'question' => '질문입니다.',
        ]);

        $response = $this->actingAs($otherUser)->post(route('questions.answer', $question), [
            'answer' => '답변입니다.',
        ]);

        $response->assertForbidden();
    }
}
