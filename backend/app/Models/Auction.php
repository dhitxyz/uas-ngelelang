<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Auction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'starting_price',
        'current_price',
        'bid_increment',
        'buy_now_price',
        'images',
        'starts_at',
        'ends_at',
        'status',
        'category',
        'winner_id',
        'is_archived',
    ];

    protected $casts = [
        'starting_price' => 'decimal:2',
        'current_price' => 'decimal:2',
        'bid_increment' => 'decimal:2',
        'buy_now_price' => 'decimal:2',
        'images' => 'array',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_archived' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function bids()
    {
        return $this->hasMany(Bid::class);
    }

    public function imageUrls(): array
    {
        $urls = [];
        foreach ($this->images ?? [] as $img) {
            if (is_array($img) && isset($img['url'])) {
                $urls[] = $img['url'];
            } elseif (is_string($img)) {
                // data lama yang disimpan sebagai path lokal
                $urls[] = asset('storage/' . $img);
            }
        }
        return $urls;
    }

    public static function resolveStatus(\Carbon\Carbon $startsAt, \Carbon\Carbon $endsAt): string
    {
        $now = now();
        return ($startsAt <= $now && $endsAt > $now) ? 'active' : 'scheduled';
    }

    public function sendEndNotifications()
    {
        // 1. Get seller
        $seller = $this->user;
        
        // 2. Get winner and bids
        $winnerBid = $this->bids()
            ->with('user')
            ->orderByDesc('amount')
            ->first();
            
        $winner = $winnerBid ? $winnerBid->user : null;
        $winnerId = $winner ? $winner->id : null;
        
        // 3. Send notification to seller
        if ($seller) {
            $msg = $winner 
                ? "Lelang Anda '{$this->title}' telah selesai. Pemenang: {$winner->name} dengan harga Rp " . number_format($this->current_price, 0, ',', '.')
                : "Lelang Anda '{$this->title}' telah selesai tanpa ada penawaran.";
                
            broadcast(new \App\Events\UserNotification(
                $seller,
                'auction_ended_seller',
                'Lelang Anda Selesai!',
                $msg,
                ['auction_id' => $this->id, 'auction_title' => $this->title]
            ));
        }
        
        // 4. Send notification to winner
        if ($winner) {
            $msg = "Selamat! Anda memenangkan lelang '{$this->title}' seharga Rp " . number_format($this->current_price, 0, ',', '.');
            broadcast(new \App\Events\UserNotification(
                $winner,
                'auction_won',
                'Anda Menang Lelang!',
                $msg,
                ['auction_id' => $this->id, 'auction_title' => $this->title, 'amount' => $this->current_price]
            ));
        }
        
        // 5. Send notification to other bidders (losers)
        $loserIds = $this->bids()
            ->where('user_id', '!=', $winnerId)
            ->distinct()
            ->pluck('user_id');
            
        foreach ($loserIds as $loserId) {
            $loser = \App\Models\User::find($loserId);
            if ($loser) {
                $msg = "Lelang '{$this->title}' telah selesai. Anda belum berhasil memenangkan lelang ini.";
                broadcast(new \App\Events\UserNotification(
                    $loser,
                    'auction_lost',
                    'Lelang Selesai',
                    $msg,
                    ['auction_id' => $this->id, 'auction_title' => $this->title]
                ));
            }
        }
    }
}
