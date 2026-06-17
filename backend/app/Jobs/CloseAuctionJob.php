<?php

namespace App\Jobs;

use App\Models\Auction;
use App\Services\AuctionService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CloseAuctionJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public Auction $auction) {}

    public function handle(AuctionService $auctionService): void
    {
        // Re-check status in case it was already closed by another job
        $this->auction->refresh();

        if ($this->auction->status !== 'active') {
            return;
        }

        $auctionService->closeAuction($this->auction);
    }
}
