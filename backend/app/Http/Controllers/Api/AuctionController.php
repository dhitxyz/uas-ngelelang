<?php

namespace App\Http\Controllers\Api;

use App\Events\ChatMessageSent;
use App\Events\ReactionSent;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAuctionRequest;
use App\Http\Requests\UpdateAuctionRequest;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\ChatMessage;
use App\Services\AuctionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * @group Auction Management
 *
 * Endpoints for managing and bidding on auctions.
 */
class AuctionController extends Controller
{
    public function __construct(private readonly AuctionService $auctionService) {}

    /**
     * List Active Auctions
     *
     * Returns a list of all active and scheduled auctions.
     *
     * @response scenario=success [{
     *   "id": 3,
     *   "title": "Laptop Gaming",
     *   "status": "active"
     * }]
     */
    public function index()
    {
        return Auction::whereIn('status', ['active', 'scheduled'])
            ->where('is_archived', false)
            ->with('user')
            ->withCount('bids')
            ->latest()
            ->get()
            ->map(fn($auction) => [
                'id'            => $auction->id,
                'user_id'       => $auction->user_id,
                'user_name'     => $auction->user->name ?? 'Penjual',
                'title'         => $auction->title,
                'description'   => $auction->description,
                'image_urls'    => $auction->imageUrls(),
                'starting_price'=> $auction->starting_price,
                'current_price' => $auction->current_price,
                'bid_increment' => $auction->bid_increment,
                'buy_now_price' => $auction->buy_now_price,
                'starts_at'     => $auction->starts_at,
                'ends_at'       => $auction->ends_at,
                'status'        => $auction->status,
                'bids_count'    => $auction->bids_count,
                'category'      => $auction->category,
                'winner_id'     => $auction->winner_id,
            ]);
    }

    /**
     * Create Auction
     *
     * Store a newly created auction.
     *
     * @authenticated
     */
    public function store(StoreAuctionRequest $request)
    {
        $auction = $this->auctionService->store(
            $request->validated(),
            $request->file('images', []),
            Auth::user()
        );

        return response()->json($auction, 201);
    }

    /**
     * Show Auction Details
     *
     * Returns detailed information about a single auction.
     */
    public function show(Auction $auction)
    {
        return response()->json([
            'id'            => $auction->id,
            'user_id'       => $auction->user_id,
            'user_name'     => $auction->user->name,
            'title'         => $auction->title,
            'description'   => $auction->description,
            'image_urls'    => $auction->imageUrls(),
            'starting_price'=> $auction->starting_price,
            'current_price' => $auction->current_price,
            'bid_increment' => $auction->bid_increment,
            'buy_now_price' => $auction->buy_now_price,
            'starts_at'     => $auction->starts_at,
            'ends_at'       => $auction->ends_at,
            'status'        => $auction->status,
            'category'      => $auction->category,
            'winner_id'     => $auction->winner_id,
            'winner_name'   => $auction->winner->name ?? null,
        ]);
    }

    /**
     * Update Auction
     *
     * Update an auction before it starts.
     *
     * @authenticated
     */
    public function update(UpdateAuctionRequest $request, Auction $auction)
    {
        if ($auction->starts_at <= now()) {
            return response()->json(['message' => 'Lelang sudah dimulai, tidak dapat diubah'], 422);
        }

        $updated = $this->auctionService->update(
            $auction,
            $request->validated(),
            $request->file('images', [])
        );

        return response()->json($updated);
    }

    /**
     * Delete Auction
     *
     * Delete an auction before it starts.
     *
     * @authenticated
     */
    public function destroy(Auction $auction)
    {
        if ($auction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Tidak punya akses'], 403);
        }

        if ($auction->starts_at <= now()) {
            return response()->json(['message' => 'Lelang sudah dimulai, tidak dapat dihapus'], 422);
        }

        $this->auctionService->deleteAuction($auction);

        return response()->json(['message' => 'Auction berhasil dihapus']);
    }

    /**
     * List Seller's Auctions
     *
     * Returns auctions created by the authenticated user, with results.
     *
     * @authenticated
     */
    public function myAuctions()
    {
        $user = Auth::user();

        return response()->json(
            $user->auctions()->latest()->get()->map(function ($auction) {
                $winnerBid = $auction->bids()->with('user')->orderByDesc('amount')->first();

                return [
                    'id'            => $auction->id,
                    'user_id'       => $auction->user_id,
                    'title'         => $auction->title,
                    'description'   => $auction->description,
                    'image_urls'    => $auction->imageUrls(),
                    'starting_price'=> $auction->starting_price,
                    'current_price' => $auction->current_price,
                    'bid_increment' => $auction->bid_increment,
                    'buy_now_price' => $auction->buy_now_price,
                    'starts_at'     => $auction->starts_at,
                    'ends_at'       => $auction->ends_at,
                    'status'        => $auction->status,
                    'category'      => $auction->category,
                    'is_archived'   => (bool) $auction->is_archived,
                    'winner'        => $winnerBid ? [
                        'name'   => $winnerBid->user->name,
                        'amount' => $winnerBid->amount,
                    ] : null,
                ];
            })
        );
    }

    /**
     * List Auctions Bid on by the Authenticated User
     *
     * @authenticated
     */
    public function myBids()
    {
        $user = Auth::user();

        $auctionIds = Bid::where('user_id', $user->id)
            ->select('auction_id')
            ->distinct()
            ->pluck('auction_id');

        return response()->json(
            Auction::whereIn('id', $auctionIds)->with('user')->get()->map(function ($auction) use ($user) {
                $myHighestBid = $auction->bids()->where('user_id', $user->id)->orderByDesc('amount')->first();
                $highestBid   = $auction->bids()->with('user')->orderByDesc('amount')->first();

                return [
                    'id'            => $auction->id,
                    'user_id'       => $auction->user_id,
                    'seller_name'   => $auction->user->name ?? 'Penjual',
                    'title'         => $auction->title,
                    'description'   => $auction->description,
                    'image_urls'    => $auction->imageUrls(),
                    'starting_price'=> $auction->starting_price,
                    'current_price' => $auction->current_price,
                    'bid_increment' => $auction->bid_increment,
                    'buy_now_price' => $auction->buy_now_price,
                    'starts_at'     => $auction->starts_at,
                    'ends_at'       => $auction->ends_at,
                    'status'        => $auction->status,
                    'category'      => $auction->category,
                    'my_highest_bid'=> $myHighestBid?->amount,
                    'highest_bid'   => $highestBid?->amount,
                    'is_winning'    => $highestBid && $highestBid->user_id === $user->id,
                    'winner_id'     => $auction->winner_id,
                ];
            })
        );
    }

    /**
     * Buy Now
     *
     * Purchase an active auction at the buy now price.
     *
     * @authenticated
     */
    public function buyNow(Auction $auction)
    {
        if ($auction->user_id === Auth::id()) {
            return response()->json(['message' => 'Tidak bisa membeli lelang milik sendiri'], 403);
        }

        if ($auction->status !== 'active' || $auction->ends_at <= now()) {
            return response()->json(['message' => 'Lelang sudah tidak aktif'], 422);
        }

        if (!$auction->buy_now_price) {
            return response()->json(['message' => 'Lelang ini tidak menyediakan opsi Beli Sekarang'], 422);
        }

        if ($auction->current_price >= $auction->buy_now_price) {
            return response()->json(['message' => 'Harga penawaran saat ini sudah mencapai atau melebihi harga beli sekarang'], 422);
        }

        $bid = $this->auctionService->buyNow($auction, Auth::user());

        return response()->json([
            'message' => 'Pembelian langsung berhasil!',
            'bid'     => $bid,
            'auction' => $auction->fresh(),
        ]);
    }

    /**
     * End Auction Manually
     *
     * Allow the owner to end an active auction early.
     *
     * @authenticated
     */
    public function endAuctionManual(Auction $auction)
    {
        if ($auction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Hanya pemilik lelang yang dapat mengakhiri lelang ini'], 403);
        }

        if ($auction->status !== 'active') {
            return response()->json(['message' => 'Lelang sudah tidak aktif'], 422);
        }

        $this->auctionService->closeAuction($auction);

        return response()->json([
            'message' => 'Lelang berhasil diakhiri secara manual!',
            'auction' => $auction->fresh(),
        ]);
    }

    /**
     * Send Chat Message
     *
     * Send a real-time message to the auction chat room.
     *
     * @authenticated
     */
    public function sendChatMessage(Request $request, Auction $auction)
    {
        $validated = $request->validate(['message' => 'required|string|max:255']);

        $chatMessage = ChatMessage::create([
            'auction_id'  => $auction->id,
            'user_id'     => Auth::id(),
            'sender_name' => Auth::user()->name,
            'message'     => $validated['message'],
        ]);

        broadcast(new ChatMessageSent($auction->id, Auth::user()->name, $validated['message']));

        return response()->json(['status' => 'sent', 'message' => $chatMessage]);
    }

    /**
     * Get Chat Messages
     *
     * Retrieve the chat history for an auction.
     */
    public function getChatMessages(Auction $auction)
    {
        return response()->json(
            ChatMessage::where('auction_id', $auction->id)->orderBy('id')->get()
        );
    }

    /**
     * Send Emoji Reaction
     *
     * Broadcast a floating emoji reaction on the auction page.
     *
     * @authenticated
     */
    public function sendReaction(Request $request, Auction $auction)
    {
        $validated = $request->validate(['reaction' => 'required|string|max:10']);

        broadcast(new ReactionSent($auction->id, Auth::user()->name, $validated['reaction']));

        return response()->json(['status' => 'sent']);
    }

    /**
     * Archive Auction
     *
     * @authenticated
     */
    public function archive(Auction $auction)
    {
        if ($auction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Hanya pemilik lelang yang dapat mengarsipkan lelang ini'], 403);
        }

        if ($auction->status !== 'ended') {
            return response()->json(['message' => 'Hanya lelang yang sudah berakhir yang dapat diarsipkan'], 422);
        }

        $auction->update(['is_archived' => true]);

        return response()->json(['message' => 'Lelang berhasil diarsipkan!']);
    }

    /**
     * Unarchive Auction
     *
     * @authenticated
     */
    public function unarchive(Auction $auction)
    {
        if ($auction->user_id !== Auth::id()) {
            return response()->json(['message' => 'Hanya pemilik lelang yang dapat memulihkan lelang ini'], 403);
        }

        $auction->update(['is_archived' => false]);

        return response()->json(['message' => 'Lelang berhasil dipulihkan dari arsip!']);
    }
}
