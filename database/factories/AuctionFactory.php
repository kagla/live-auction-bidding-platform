<?php

namespace Database\Factories;

use App\Models\Auction;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Auction>
 */
class AuctionFactory extends Factory
{
    public function definition(): array
    {
        $startingPrice = fake()->numberBetween(10000, 1000000);

        return [
            'user_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'starting_price' => $startingPrice,
            'current_price' => $startingPrice,
            'buy_now_price' => $startingPrice * 2,
            'bid_increment' => 1000,
            'starts_at' => now(),
            'ends_at' => now()->addHours(24),
            'status' => 'active',
        ];
    }
}
