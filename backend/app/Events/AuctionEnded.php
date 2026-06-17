<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Auction;

class AuctionEnded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Auction $auction)
    {
        //
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('auctions'),
            new Channel('auction.' . $this->auction->id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'auction.ended';
    }

    public function broadcastWith(): array
    {
        $winnerBid = $this->auction->bids()
            ->with('user')
            ->orderByDesc('amount')
            ->first();

        return [
            'auction_id' => $this->auction->id,
            'status' => 'ended',
            'winner' => $winnerBid ? [
                'user_id' => $winnerBid->user_id,
                'name' => $winnerBid->user->name,
                'amount' => $winnerBid->amount,
            ] : null,
        ];
    }
}
