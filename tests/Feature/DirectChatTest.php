<?php

namespace Tests\Feature;

use App\Models\{DirectMessage, Report, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
            ->assertJsonPath('conversations.1.unread_count', 1)
            ->assertJsonPath('conversations.1.partner.name', 'Bạn Học 1');
    }

    public function test_conversations_are_paginated_and_hidden_messages_are_excluded(): void
    {
        $user = User::factory()->create();
        $template = User::factory()->make();
        $attributes = $template->getAttributes();
        unset($attributes['id']);
        $partnerRows = [];
        for ($index = 1; $index <= 31; $index++) {
            $partnerRows[] = array_merge($attributes, [
                'name' => "Conversation partner {$index}",
                'email' => "conversation-partner-{$index}@example.test",
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        DB::table('users')->insert($partnerRows);
        $partners = User::whereIn('email', collect($partnerRows)->pluck('email'))->get();

        foreach ($partners as $index => $partner) {
            DirectMessage::create([
                'sender_id' => $partner->id,
                'receiver_id' => $user->id,
                'body' => "Tin nhắn hội thoại {$index}.",
            ]);
        }

        $firstPage = $this->actingAs($user)->getJson(route('chat.conversations'));
        $firstPage->assertOk()
            ->assertJsonCount(30, 'conversations')
            ->assertJsonPath('has_more', true)
            ->assertJsonPath('next_page', 2);

        $secondPage = $this->getJson(route('chat.conversations', ['page' => 2]));
        $secondPage->assertOk()
            ->assertJsonCount(1, 'conversations')
            ->assertJsonPath('has_more', false)
            ->assertJsonPath('next_page', null);

        $hiddenMessage = DirectMessage::firstOrFail();
        $hiddenMessage->update(['is_hidden' => true]);

        $response = $this->getJson(route('chat.conversations'));
        $partnerIds = collect($response->json('conversations'))->pluck('partner.id');
        $this->assertNotContains($hiddenMessage->sender_id, $partnerIds->all());
        $response->assertJsonMissing(['body' => $hiddenMessage->body]);
    }

    public function test_recipient_can_report_a_message_for_moderator_review(): void
    {
        $sender = User::factory()->create(['name' => 'Người gửi']);
        $recipient = User::factory()->create(['name' => 'Người nhận']);
        $moderator = User::factory()->create(['role' => 'moderator']);
        $message = DirectMessage::create([
            'sender_id' => $sender->id,
            'receiver_id' => $recipient->id,
            'body' => 'Tin nhắn cần được kiểm duyệt.',
        ]);

        $this->actingAs($sender)
            ->postJson(route('chat.messages.report', $message), ['reason' => 'Tự báo cáo'])
            ->assertForbidden();

        $this->actingAs($recipient)
            ->postJson(route('chat.messages.report', $message), ['reason' => 'Nội dung quấy rối'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue($sender->notifications()->where('data->type', 'reported')->exists());
        $this->assertTrue($moderator->notifications()->where('data->type', 'moderation_report')->exists());

        $this->postJson(route('chat.messages.report', $message), ['reason' => 'Báo cáo lặp lại'])
            ->assertConflict();

        $report = Report::where('reportable_type', DirectMessage::class)
            ->where('reportable_id', $message->id)
            ->firstOrFail();

        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Tin nhắn cần được kiểm duyệt.')
            ->assertSee('Ẩn tin nhắn');

        $this->actingAs($moderator)
            ->post(route('moderation.hide', $report), [
                'moderation_reason' => 'Tin nhắn vi phạm quy định.',
            ])
            ->assertRedirect();

        $this->assertTrue((bool) $message->fresh()->is_hidden);
        $this->assertTrue($sender->notifications()->where('data->type', 'content_removed')->exists());
        $this->assertSame(0, (int) $sender->fresh()->reputation);
        $this->assertSame(0, $recipient->fresh()->unreadMessagesCount());
        $this->actingAs($recipient)
            ->getJson(route('chat.messages', $sender))
            ->assertJsonMissing(['body' => 'Tin nhắn cần được kiểm duyệt.']);

        $this->actingAs($moderator)
            ->post(route('moderation.restore', ['type' => 'message', 'id' => $message->id]))
            ->assertRedirect();
        $this->assertFalse((bool) $message->fresh()->is_hidden);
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

    public function test_opening_unread_counts_as_a_page_returns_to_the_forum(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('chat.unread-counts'), ['Accept' => 'text/html'])
            ->assertRedirect(route('questions.index'));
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
