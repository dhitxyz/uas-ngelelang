<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Auction;
use App\Models\Bid;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

class BidTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Prevent event broadcasting from calling external services during test
        Event::fake();
    }

    public function test_user_can_place_valid_bid(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Barang Antik',
            'description' => 'Barang seni Bali lama',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/bid", [
                'amount' => 110000,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('bids', [
            'auction_id' => $auction->id,
            'user_id' => $bidder->id,
            'amount' => 110000,
        ]);
        
        $this->assertEquals(110000, $auction->fresh()->current_price);
    }

    public function test_user_cannot_bid_on_own_auction(): void
    {
        $seller = User::factory()->create();

        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Barang Antik',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($seller)
            ->postJson("/api/auctions/{$auction->id}/bid", [
                'amount' => 110000,
            ]);

        $response->assertStatus(403);
        $response->assertJsonPath('message', 'Tidak bisa menawar lelang milik sendiri');
    }

    public function test_user_cannot_bid_below_minimum(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Barang Antik',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        // Minimum is starting_price (100000) + increment (10000) = 110000
        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/bid", [
                'amount' => 105000,
            ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'Bid minimal adalah 110000');
    }

    public function test_user_cannot_bid_on_inactive_auction(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Barang Antik',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'scheduled',
        ]);

        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/bid", [
                'amount' => 110000,
            ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'Lelang belum aktif atau sudah selesai');
    }

    public function test_anti_sniping_extends_auction(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        // Ends in 10 seconds (less than 30 seconds threshold)
        $endsAt = now()->addSeconds(10);

        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Barang Antik',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => $endsAt,
            'status' => 'active',
        ]);

        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/bid", [
                'amount' => 110000,
            ]);

        $response->assertStatus(201);
        
        // The ends_at time should have been extended by 1 minute (60 seconds)
        $expectedNewEndsAt = $endsAt->copy()->addMinute();
        $this->assertEquals(
            $expectedNewEndsAt->toDateTimeString(), 
            $auction->fresh()->ends_at->toDateTimeString()
        );
    }

    public function test_buy_now_closes_auction(): void
    {
        $seller = User::factory()->create();
        $bidder = User::factory()->create();

        $auction = Auction::create([
            'user_id' => $seller->id,
            'title' => 'Barang Antik',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'buy_now_price' => 300000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($bidder)
            ->postJson("/api/auctions/{$auction->id}/buy-now");

        $response->assertStatus(200);
        $response->assertJsonPath('message', 'Pembelian langsung berhasil!');
        
        $freshAuction = $auction->fresh();
        $this->assertEquals('ended', $freshAuction->status);
        $this->assertEquals(300000, $freshAuction->current_price);
        
        $this->assertDatabaseHas('bids', [
            'auction_id' => $auction->id,
            'user_id' => $bidder->id,
            'amount' => 300000,
            'is_winner' => true,
        ]);
    }
}
