<?php

namespace Tests\Feature;

use App\Models\Friendship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FriendRequestInteractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_friend_request_can_be_accepted_without_a_page_redirect(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $friendship = Friendship::create([
            'user_id' => $sender->id,
            'friend_id' => $recipient->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($recipient)
            ->postJson(route('friends.accept', $sender));

        $response->assertOk()
            ->assertJsonPath('message', 'Bạn và ' . $sender->name . ' hiện đã trở thành bạn bè!');

        $this->assertDatabaseHas('friendships', [
            'id' => $friendship->id,
            'status' => 'accepted',
        ]);
    }

    public function test_friend_request_can_be_declined_without_a_page_redirect(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        $friendship = Friendship::create([
            'user_id' => $sender->id,
            'friend_id' => $recipient->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($recipient)
            ->postJson(route('friends.decline', $sender));

        $response->assertOk()
            ->assertJsonPath('message', 'Đã từ chối lời mời kết bạn từ ' . $sender->name . '.');

        $this->assertDatabaseMissing('friendships', ['id' => $friendship->id]);
    }

    public function test_received_requests_page_renders_profile_and_action_controls(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        Friendship::create([
            'user_id' => $sender->id,
            'friend_id' => $recipient->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($recipient)
            ->get(route('friends.index', ['tab' => 'requests']));

        $response->assertOk()
            ->assertSee('Xem hồ sơ')
            ->assertSee('Chấp nhận')
            ->assertSee('Từ chối')
            ->assertSee('data-friend-request-action="accept"', false)
            ->assertSee('data-friend-request-action="decline"', false);
    }

    public function test_sending_friend_requests_is_rate_limited(): void
    {
        $sender = User::factory()->create();
        $recipient = User::factory()->create();
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $this->actingAs($sender)->post(route('friends.request', $recipient));
        }

        $this->actingAs($sender)
            ->postJson(route('friends.request', $recipient))
            ->assertTooManyRequests();
    }
}
