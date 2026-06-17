<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bid;
use App\Models\Auction;
use App\Events\BidPlaced;
use App\Events\UserOutbid;
use App\Http\Requests\StoreBidRequest;
use Illuminate\Support\Facades\Auth;

/**
 * @group Bid Management
 *
 * Endpoints for submitting and retrieving bidding histories.
 */
class BidController extends Controller
{
    /**
     * List Auction Bids
     *
     * Returns a list of all penawaran (bids) placed on a specific auction.
     */
    public function index(Auction $auction)
    {
        return $auction->bids()
            ->with('user:id,name')
            ->orderByDesc('amount')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($bid) {
                return [
                    'id' => $bid->id,
                    'user_id' => $bid->user_id,
                    'bidder_name' => $bid->user->name,
                    'amount' => $bid->amount,
                    'created_at' => $bid->created_at->toIso8601String(),
                ];
            });
    }

    /**
     * Place a Bid
     *
     * Submit a new penawaran (bid) on an active auction.
     * 
     * @authenticated
     */
    public function store(StoreBidRequest $request, Auction $auction)
    {
        $validated = $request->validated();

        if ($auction->user_id === Auth::id()) {
            return response()->json([
                'message' => 'Tidak bisa menawar lelang milik sendiri'
            ], 403);
        }

        try {
            $result = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $auction) {
                // Lock the auction row for update to prevent race conditions
                $lockedAuction = Auction::where('id', $auction->id)->lockForUpdate()->first();

                if ($lockedAuction->status !== 'active' || $lockedAuction->ends_at <= now()) {
                    throw new \Exception('Lelang belum aktif atau sudah selesai', 422);
                }

                $minimumBid = $lockedAuction->current_price + $lockedAuction->bid_increment;

                if ($validated['amount'] < $minimumBid) {
                    throw new \Exception('Bid minimal adalah ' . $minimumBid, 422);
                }

                $previousHighestBid = $lockedAuction->bids()
                    ->orderByDesc('amount')
                    ->first();

                // Anti-sniping: Extend auction by 1 minute if bid is placed in the final 30 seconds
                $now = now();
                if ($lockedAuction->ends_at->diffInSeconds($now) <= 30) {
                    $lockedAuction->ends_at = $lockedAuction->ends_at->addMinute();
                }

                $lockedAuction->current_price = $validated['amount'];
                $lockedAuction->save();

                $newBid = Bid::create([
                    'auction_id' => $lockedAuction->id,
                    'user_id' => Auth::id(),
                    'amount' => $validated['amount'],
                ]);

                return [
                    'bid' => $newBid,
                    'previousHighestBid' => $previousHighestBid,
                    'lockedAuction' => $lockedAuction
                ];
            });
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], $e->getCode() ?: 422);
        }

        $newBid = $result['bid'];
        $previousHighestBid = $result['previousHighestBid'];
        $lockedAuction = $result['lockedAuction'];

        // Refresh the loaded relation so the broadcast payload contains the updated ends_at
        $newBid->setRelation('auction', $lockedAuction);

        broadcast(new BidPlaced($newBid));

        if ($previousHighestBid && $previousHighestBid->user_id !== Auth::id()) {
            broadcast(new UserOutbid(
                $previousHighestBid->user,
                $lockedAuction,
                $validated['amount']
            ));
        }

        return response()->json($newBid, 201);
    }
}
