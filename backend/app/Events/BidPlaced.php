<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use App\Models\Bid;

class BidPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Bid $bid;

    /**
     * Create a new event instance.
     */
    public function __construct(Bid $bid)
    {
        $this->bid = $bid;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('auction.' . $this->bid->auction_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'bid.placed';
    }

    public function broadcastWith(): array
    {
        $this->bid->load(['user', 'auction']);

        return [
            'id' => $this->bid->id,
            'auction_id' => $this->bid->auction_id,
            'user_id' => $this->bid->user_id,
            'bidder_name' => $this->bid->user->name,
            'amount' => $this->bid->amount,
            'highest_bid' => $this->bid->amount,
            'bids_count' => $this->bid->auction->bids()->count(),
            'ends_at' => $this->bid->auction->ends_at->toIso8601String(),
        ];
    }
}
