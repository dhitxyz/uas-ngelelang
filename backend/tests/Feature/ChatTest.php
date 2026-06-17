<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Auction;
use App\Models\ChatMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Fake events to prevent trying to connect to Reverb during testing
        Event::fake();
    }

    public function test_user_can_send_chat_message_which_persists_in_db(): void
    {
        $user = User::factory()->create();
        $auction = Auction::create([
            'user_id' => $user->id,
            'title' => 'Test Item',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->postJson("/api/auctions/{$auction->id}/chat", [
                'message' => 'Hello World!',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('status', 'sent');

        $this->assertDatabaseHas('chat_messages', [
            'auction_id' => $auction->id,
            'user_id' => $user->id,
            'sender_name' => $user->name,
            'message' => 'Hello World!',
        ]);
    }

    public function test_can_retrieve_all_chat_history_chronologically(): void
    {
        $user = User::factory()->create();
        $auction = Auction::create([
            'user_id' => $user->id,
            'title' => 'Test Item 3',
            'starting_price' => 100000,
            'current_price' => 100000,
            'bid_increment' => 10000,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHour(),
            'status' => 'active',
        ]);

        // Create 25 messages directly in the DB
        for ($i = 1; $i <= 25; $i++) {
            ChatMessage::create([
                'auction_id' => $auction->id,
                'user_id' => $user->id,
                'sender_name' => $user->name,
                'message' => "Message {$i}",
            ]);
        }

        // Fetch chat history endpoint
        $response = $this->getJson("/api/auctions/{$auction->id}/chat");

        $response->assertStatus(200)
            ->assertJsonCount(25);

        // Verify it returned the messages in ascending order (Message 1 to 25)
        $messages = $response->json();
        $this->assertEquals('Message 1', $messages[0]['message']);
        $this->assertEquals('Message 25', $messages[24]['message']);
    }
}
