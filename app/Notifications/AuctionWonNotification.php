<?php

namespace App\Notifications;

use App\Models\Auction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AuctionWonNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Auction $auction,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("축하합니다! '{$this->auction->title}' 경매에서 낙찰되었습니다.")
            ->line("낙찰 금액: " . number_format($this->auction->current_price) . "원")
            ->action('경매 보기', route('auctions.show', $this->auction))
            ->line('감사합니다!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'auction_id' => $this->auction->id,
            'title' => $this->auction->title,
            'final_price' => $this->auction->current_price,
            'message' => "'{$this->auction->title}' 경매에서 낙찰되었습니다.",
            'type' => 'auction_won',
        ];
    }
}
