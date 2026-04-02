<?php

namespace App\Events;

use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BidPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Auction $auction,
        public Bid $bid,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('auction.' . $this->auction->id),
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'current_price' => $this->auction->current_price,
            'bid_count' => $this->auction->bid_count,
            'ends_at' => $this->auction->ends_at->toIso8601String(),
            'latest_bid' => [
                'user_name' => $this->bid->user->name,
                'amount' => $this->bid->amount,
                'time' => $this->bid->created_at->diffForHumans(),
            ],
        ];
    }
}
