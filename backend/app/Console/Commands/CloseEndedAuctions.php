<?php

namespace App\Console\Commands;

use App\Jobs\CloseAuctionJob;
use App\Models\Auction;
use Illuminate\Console\Command;

class CloseEndedAuctions extends Command
{
    protected $signature = 'auctions:close-ended-auctions';

    protected $description = 'Dispatch CloseAuctionJob for active auctions whose end time has passed';

    public function handle(): void
    {
        $auctions = Auction::where('status', 'active')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($auctions as $auction) {
            CloseAuctionJob::dispatch($auction);
        }

        $this->info("Dispatched CloseAuctionJob for {$auctions->count()} auction(s).");
    }
}
