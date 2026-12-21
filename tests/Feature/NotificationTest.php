<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Report;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\AcceptedAnswerNotification;
use App\Notifications\ForumActivityNotification;
use App\Notifications\NewAnswerNotification;
use App\Notifications\NewCommentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_answering_question_sends_notification_to_author(): void
    {
        $author = User::factory()->create();
        $answerer = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Làm sao giải quyết vấn đề bộ nhớ trong PHP?',
            'body' => 'Nội dung câu hỏi dài hơn hai mươi ký tự hợp lệ.',
            'post_type' => 'question',
        ]);

        $response = $this->actingAs($answerer)->post(route('answers.store', $question), [
            'body' => 'Đây là câu trả lời chi tiết cho câu hỏi của bạn.',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('answers', [
            'question_id' => $question->id,
            'user_id' => $answerer->id,
        ]);

        $this->assertEquals(1, $author->notifications()->count());
        $notification = $author->notifications()->first();
        $this->assertEquals(NewAnswerNotification::class, $notification->type);
        $this->assertEquals($answerer->name, $notification->data['user_name']);
        $this->assertEquals($question->id, $notification->data['question_id']);
    }

    public function test_accepting_answer_sends_notification_to_answer_author(): void
    {
        $author = User::factory()->create();
        $answerer = User::factory()->create(['reputation' => 0]);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Làm sao giải quyết vấn đề bộ nhớ trong PHP?',
            'body' => 'Nội dung câu hỏi dài hơn hai mươi ký tự hợp lệ.',
            'post_type' => 'question',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerer->id,
            'body' => 'Bạn nên dùng generator thay vì load toàn bộ mảng vào ram.',
        ]);

        $response = $this->actingAs($author)->post(route('answers.accept', $answer));
        $response->assertRedirect();

        $this->assertEquals(1, $answerer->notifications()->count());
        $notification = $answerer->notifications()->first();
        $this->assertEquals(AcceptedAnswerNotification::class, $notification->type);
        $this->assertEquals($author->name, $notification->data['user_name']);
    }

    public function test_commenting_on_question_sends_notification(): void
    {
        $author = User::factory()->create();
        $commenter = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Làm sao giải quyết vấn đề bộ nhớ trong PHP?',
            'body' => 'Nội dung câu hỏi dài hơn hai mươi ký tự hợp lệ.',
            'post_type' => 'question',
        ]);

        $response = $this->actingAs($commenter)->postJson(route('comments.store'), [
            'type' => 'question',
            'id' => $question->id,
            'body' => 'Bình luận trao đổi thêm về bài viết.',
        ]);

        $response->assertOk();
        $this->assertEquals(1, $author->notifications()->count());
        $notification = $author->notifications()->first();
        $this->assertEquals(NewCommentNotification::class, $notification->type);
        $this->assertEquals($commenter->name, $notification->data['user_name']);
    }

    public function test_user_can_view_and_mark_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'Làm sao giải quyết vấn đề bộ nhớ trong PHP?',
            'body' => 'Nội dung câu hỏi dài hơn hai mươi ký tự hợp lệ.',
            'post_type' => 'question',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $otherUser->id,
            'body' => 'Đây là một câu trả lời mẫu cho bài viết.',
        ]);

        $user->notify(new NewAnswerNotification($answer, $question));
        $this->assertEquals(1, $user->unreadNotifications()->count());

        // View notifications page
        $pageResponse = $this->actingAs($user)->get(route('notifications.index'));
        $pageResponse->assertOk();
        $pageResponse->assertSee('Thông báo của bạn');

        // Unread JSON endpoint
        $unreadResponse = $this->actingAs($user)->getJson(route('notifications.unread'));
        $unreadResponse->assertOk()
            ->assertJsonPath('unread_count', 1);

        $notificationId = $user->unreadNotifications()->first()->id;

        // Mark single as read
        $readResponse = $this->actingAs($user)->postJson(route('notifications.read', $notificationId));
        $readResponse->assertOk();
        $this->assertEquals(0, $user->unreadNotifications()->count());

        // Add another and mark all as read
        $user->notify(new NewAnswerNotification($answer, $question));
        $this->assertEquals(1, $user->unreadNotifications()->count());

        $markAllResponse = $this->actingAs($user)->post(route('notifications.mark-all-read'));
        $markAllResponse->assertRedirect();
        $this->assertEquals(0, $user->unreadNotifications()->count());
    }

    public function test_notification_links_keep_the_current_host(): void
    {
        $user = User::factory()->create();
        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'Câu hỏi kiểm tra liên kết thông báo hiện tại',
            'body' => 'Nội dung câu hỏi dài hơn hai mươi ký tự hợp lệ.',
            'post_type' => 'question',
        ]);
        $user->notify(new ForumActivityNotification(
            'reputation_up',
            'Điểm uy tín tăng',
            'Bạn vừa nhận điểm uy tín.',
            "http://localhost:8000/questions/{$question->id}#answer-1"
        ));
        $notification = $user->notifications()->firstOrFail();
        $target = "/questions/{$question->id}#answer-1";

        $this->actingAs($user)
            ->getJson(route('notifications.unread'))
            ->assertJsonPath('notifications.0.data.url', $target);

        \Illuminate\Support\Facades\URL::forceRootUrl('http://127.0.0.1:8000');

        $this->post("/notifications/{$notification->id}/read")
            ->assertRedirect("http://127.0.0.1:8000/questions/{$question->id}#answer-1");
    }

    public function test_grouped_subjects_rendered_in_forms(): void
    {
        $user = User::factory()->create();
        $subject = Subject::create([
            'code' => 'ITEC3402',
            'name' => 'Lập trình web nâng cao',
        ]);

        $createResponse = $this->actingAs($user)->get(route('questions.create'));
        $createResponse->assertOk();
        $createResponse->assertSee('ITEC3402');
        $createResponse->assertSee('Chuyên ngành Công nghệ thông tin');

        $question = Question::create([
            'user_id' => $user->id,
            'subject_id' => $subject->id,
            'title' => 'Câu hỏi có môn học cụ thể hơn mười ký tự',
            'body' => 'Nội dung câu hỏi dài hơn hai mươi ký tự.',
            'post_type' => 'question',
        ]);

        $editResponse = $this->actingAs($user)->get(route('questions.edit', $question));
        $editResponse->assertOk();
        $editResponse->assertSee('ITEC3402');
    }

    public function test_notifications_sent_for_downvote_unaccept_report_and_content_removal(): void
    {
        $author = User::factory()->create(['reputation' => 30]);
        $asker = User::factory()->create(['reputation' => 30]);
        $moderator = User::factory()->create(['role' => 'moderator', 'reputation' => 30]);

        $question = Question::create([
            'user_id' => $asker->id,
            'title' => 'Câu hỏi kiểm tra thông báo trừ điểm và báo cáo',
            'body' => 'Nội dung câu hỏi đủ hai mươi ký tự hợp lệ.',
            'post_type' => 'question',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $author->id,
            'body' => 'Câu trả lời mẫu để kiểm tra các loại thông báo.',
        ]);

        // Accept then unaccept -> both accepted and reputation_deducted notifications
        $this->actingAs($asker)->post(route('answers.accept', $answer));
        $this->actingAs($asker)->post(route('answers.accept', $answer));

        $this->assertTrue(
            $author->notifications()->where('data->type', 'reputation_deducted')->exists()
        );

        // Downvote -> reputation_deducted notification
        $this->actingAs($asker)->post(route('votes.store'), [
            'type' => 'answer',
            'id' => $answer->id,
            'value' => -1,
        ]);
        $this->assertSame(
            2,
            $author->notifications()->where('data->type', 'reputation_deducted')->count()
        );

        // Report -> author receives 'reported' and moderator receives 'moderation_report'
        $this->actingAs($asker)->post(route('reports.store'), [
            'type' => 'answer',
            'id' => $answer->id,
            'reason' => 'Nội dung chưa phù hợp với chủ đề.',
        ]);

        $this->assertTrue(
            $author->notifications()->where('data->type', 'reported')->exists()
        );
        $this->assertTrue(
            $moderator->notifications()->where('data->type', 'moderation_report')->exists()
        );

        // Moderation hide -> author receives 'content_removed'
        $report = Report::firstOrFail();
        $this->actingAs($moderator)->post(route('moderation.hide', $report), [
            'moderation_reason' => 'Nội dung vi phạm quy định diễn đàn.',
        ]);

        $this->assertTrue(
            $author->notifications()->where('data->type', 'content_removed')->exists()
        );

        // Top navbar bell is removed while orange floating bubble remains
        $this->actingAs($author)
            ->get(route('questions.index'))
            ->assertOk()
            ->assertSee('Mở bảng thông báo')
            ->assertDontSee('aria-label="Thông báo"', false);

        // Unread endpoint returns only unread notifications
        $this->actingAs($author)
            ->getJson(route('notifications.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', $author->unreadNotifications()->count());
    }
}
