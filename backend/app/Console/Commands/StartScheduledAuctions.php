<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Auction;

class StartScheduledAuctions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'auctions:start-scheduled-auctions';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start scheduled auctions that have reached their start time';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $auctions = Auction::where('status', 'scheduled')
            ->where('starts_at', '<=', now())
            ->get();

        foreach ($auctions as $auction) {
            $auction->update([
                'status' => 'active',
            ]);

            broadcast(new \App\Events\AuctionStarted($auction));
        }

        $this->info('Scheduled auctions started successfully.');
    }
}
