<?php

namespace App\Services;

use App\Events\AuctionEnded;
use App\Events\AuctionStarted;
use App\Events\BidPlaced;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\User;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;
use Illuminate\Http\UploadedFile;

class AuctionService
{
    public function store(array $data, array $imageFiles, User $user): Auction
    {
        $startsAt = \Carbon\Carbon::parse($data['starts_at']);
        $endsAt   = \Carbon\Carbon::parse($data['ends_at']);
        $status   = Auction::resolveStatus($startsAt, $endsAt);

        $auction = Auction::create([
            'user_id'        => $user->id,
            'title'          => $data['title'],
            'description'    => $data['description'] ?? null,
            'images'         => $this->storeImages($imageFiles),
            'starting_price' => $data['starting_price'],
            'current_price'  => $data['starting_price'],
            'bid_increment'  => $data['bid_increment'],
            'buy_now_price'  => $data['buy_now_price'] ?? null,
            'starts_at'      => $data['starts_at'],
            'ends_at'        => $data['ends_at'],
            'status'         => $status,
            'category'       => $data['category'] ?? null,
        ]);

        if ($status === 'active') {
            broadcast(new AuctionStarted($auction));
        }

        return $auction;
    }

    public function update(Auction $auction, array $data, array $imageFiles): Auction
    {
        $images = $auction->images ?? [];

        if (!empty($imageFiles)) {
            foreach ($images as $img) {
                $publicId = is_array($img) ? ($img['public_id'] ?? null) : null;
                if ($publicId) Cloudinary::uploadApi()->destroy($publicId);
            }
            $images = $this->storeImages($imageFiles);
        }

        $startsAt = \Carbon\Carbon::parse($data['starts_at']);
        $endsAt   = \Carbon\Carbon::parse($data['ends_at']);
        $status   = Auction::resolveStatus($startsAt, $endsAt);

        $auction->update([
            'title'          => $data['title'],
            'description'    => $data['description'] ?? null,
            'images'         => $images,
            'starting_price' => $data['starting_price'],
            'current_price'  => $data['starting_price'],
            'bid_increment'  => $data['bid_increment'],
            'buy_now_price'  => $data['buy_now_price'] ?? null,
            'starts_at'      => $data['starts_at'],
            'ends_at'        => $data['ends_at'],
            'status'         => $status,
            'category'       => $data['category'] ?? null,
        ]);

        if ($status === 'active') {
            broadcast(new AuctionStarted($auction->fresh()));
        }

        return $auction->fresh();
    }

    public function deleteAuction(Auction $auction): void
    {
        foreach ($auction->images ?? [] as $img) {
            $publicId = is_array($img) ? ($img['public_id'] ?? null) : null;
            if ($publicId) Cloudinary::uploadApi()->destroy($publicId);
        }
        $auction->delete();
    }

    public function closeAuction(Auction $auction): void
    {
        $winnerBid = $auction->bids()->orderByDesc('amount')->first();

        if ($winnerBid) {
            $winnerBid->update(['is_winner' => true]);
        }

        $auction->update([
            'status'    => 'ended',
            'winner_id' => $winnerBid?->user_id,
        ]);

        $auction->sendEndNotifications();
        broadcast(new AuctionEnded($auction));
    }

    public function buyNow(Auction $auction, User $buyer): Bid
    {
        $bid = Bid::create([
            'auction_id' => $auction->id,
            'user_id'    => $buyer->id,
            'amount'     => $auction->buy_now_price,
            'is_winner'  => true,
        ]);

        $auction->update([
            'current_price' => $auction->buy_now_price,
            'status'        => 'ended',
            'winner_id'     => $buyer->id,
        ]);

        $auction->sendEndNotifications();
        broadcast(new BidPlaced($bid));
        broadcast(new AuctionEnded($auction->fresh()));

        return $bid;
    }

    private function storeImages(array $imageFiles): array
    {
        $results = [];
        foreach ($imageFiles as $file) {
            if (!$file instanceof UploadedFile) continue;
            $response = Cloudinary::uploadApi()->upload($file->getRealPath(), [
                'folder' => 'auctions',
            ]);
            $results[] = [
                'public_id' => $response['public_id'],
                'url'       => $response['secure_url'],
            ];
        }
        return $results;
    }
}
