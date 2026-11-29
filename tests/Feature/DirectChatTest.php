<?php

namespace Tests\Feature;

use App\Models\DirectMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_send_and_receive_direct_messages(): void
    {
        $sender = User::factory()->create(['name' => 'Nguyễn Văn A']);
        $receiver = User::factory()->create(['name' => 'Trần Thị B']);

        // Send a message
        $response = $this->actingAs($sender)->postJson(route('chat.send', $receiver), [
            'body' => 'Chào bạn, cho mình hỏi về môn Lập trình Web với!',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.body', 'Chào bạn, cho mình hỏi về môn Lập trình Web với!');

        $this->assertDatabaseHas('direct_messages', [
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'body' => 'Chào bạn, cho mình hỏi về môn Lập trình Web với!',
            'read_at' => null,
        ]);

        $this->assertEquals(1, $receiver->unreadMessagesCount());
    }

    public function test_user_cannot_send_message_to_themselves(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('chat.send', $user), [
            'body' => 'Nói chuyện một mình',
        ]);

        $response->assertStatus(422);
    }

    public function test_viewing_messages_marks_them_as_read(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();

        $msg = DirectMessage::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'body' => 'Tin nhắn thử nghiệm chưa đọc',
            'read_at' => null,
        ]);

        $this->assertEquals(1, $receiver->unreadMessagesCount());

        // Receiver opens the chat
        $response = $this->actingAs($receiver)->getJson(route('chat.messages', $sender));
        $response->assertOk()
            ->assertJsonCount(1, 'messages');

        $this->assertNotNull($msg->fresh()->read_at);
        $this->assertEquals(0, $receiver->unreadMessagesCount());
    }

    public function test_conversations_list_returns_recent_chat_partners(): void
    {
        $user = User::factory()->create();
        $partner1 = User::factory()->create(['name' => 'Bạn Học 1']);
        $partner2 = User::factory()->create(['name' => 'Bạn Học 2']);

        DirectMessage::create([
            'sender_id' => $partner1->id,
            'receiver_id' => $user->id,
            'body' => 'Bài tập 1 đã làm chưa?',
            'created_at' => now()->subMinutes(10),
        ]);

        DirectMessage::create([
            'sender_id' => $user->id,
            'receiver_id' => $partner2->id,
            'body' => 'Ok mai gặp ở thư viện nhé.',
            'created_at' => now()->subMinutes(2),
        ]);

        $response = $this->actingAs($user)->getJson(route('chat.conversations'));
        $response->assertOk()
            ->assertJsonCount(2, 'conversations')
            ->assertJsonPath('conversations.0.partner.name', 'Bạn Học 2')
            ->assertJsonPath('conversations.1.partner.name', 'Bạn Học 1');
    }

    public function test_unread_counts_returns_sync_data(): void
    {
        $user = User::factory()->create();
        $sender = User::factory()->create();

        DirectMessage::create([
            'sender_id' => $sender->id,
            'receiver_id' => $user->id,
            'body' => 'Tin nhắn chưa đọc',
            'read_at' => null,
        ]);

        $response = $this->actingAs($user)->getJson(route('chat.unread-counts'));
        $response->assertOk()
            ->assertJsonPath('unread_messages', 1)
            ->assertJsonPath('unread_notifications', 0);
    }

    public function test_search_users_for_chat(): void
    {
        $user = User::factory()->create(['name' => 'Nguyễn Minh Quân']);
        $other1 = User::factory()->create(['name' => 'Lê Thị Thuỷ']);
        $other2 = User::factory()->create(['name' => 'Lê Văn Nam']);

        $response = $this->actingAs($user)->getJson(route('chat.search-users', ['q' => 'Lê']));
        $response->assertOk()
            ->assertJsonCount(2, 'users');
    }

    public function test_floating_chat_bubbles_rendered_in_app_layout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('questions.index'));
        $response->assertOk();
        $response->assertSee('Tin nhắn riêng');
        $response->assertSee('Thông báo mới');
    }
}
