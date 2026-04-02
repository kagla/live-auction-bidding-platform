<?php

namespace App\Notifications;

use App\Models\Auction;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuctionSoldNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Auction $auction,
        public User $winner,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("'{$this->auction->title}' 경매가 낙찰되었습니다!")
            ->line("낙찰 금액: " . number_format($this->auction->current_price) . "원")
            ->line("낙찰자: {$this->winner->name}")
            ->action('경매 보기', route('auctions.show', $this->auction))
            ->line('감사합니다!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'auction_id' => $this->auction->id,
            'title' => $this->auction->title,
            'final_price' => $this->auction->current_price,
            'winner_name' => $this->winner->name,
            'message' => "'{$this->auction->title}' 경매가 낙찰되었습니다!",
            'type' => 'auction_sold',
        ];
    }
}
