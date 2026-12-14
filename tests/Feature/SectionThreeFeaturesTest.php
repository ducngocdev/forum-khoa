<?php

namespace Tests\Feature;

use App\Models\{Answer, AuditLog, Comment, DirectMessage, Question, Report, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SectionThreeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_search_handles_short_tokens_and_unaccented_vietnamese(): void
    {
        $user = User::factory()->create();

        $cppQuestion = Question::create([
            'user_id' => $user->id,
            'title' => 'Tìm hiểu con trỏ trong C++ cơ bản',
            'body' => 'Em muốn biết cách dùng con trỏ và tham chiếu trong C++.',
        ]);
        $algoQuestion = Question::create([
            'user_id' => $user->id,
            'title' => 'Thuật toán sắp xếp nhanh hoạt động ra sao?',
            'body' => 'Phân tích độ phức tạp dữ liệu của thuật toán quicksort.',
        ]);

        // Short symbol token "C++"
        $this->get(route('questions.index', ['q' => 'C++']))
            ->assertOk()
            ->assertSee($cppQuestion->title)
            ->assertDontSee($algoQuestion->title);

        // Unaccented Vietnamese query with d/đ ("du lieu" / "thuat toan")
        $this->get(route('questions.index', ['q' => 'thuat toan']))
            ->assertOk()
            ->assertSee($algoQuestion->title)
            ->assertDontSee($cppQuestion->title);

        $this->get(route('questions.index', ['q' => 'du lieu']))
            ->assertOk()
            ->assertSee($algoQuestion->title);
    }

    public function test_question_answers_are_paginated(): void
    {
        $author = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A question with many answers',
            'body' => 'This question has enough content to render the detail page.',
        ]);
        $answers = [];

        for ($i = 1; $i <= 21; $i++) {
            $answers[] = Answer::create([
                'question_id' => $question->id,
                'user_id' => $author->id,
                'body' => "Answer body number {$i} with enough content.",
                'score' => 22 - $i,
            ]);
        }

        $firstPage = $this->get(route('questions.show', $question));
        $firstPage->assertOk()
            ->assertSee('21 câu trả lời')
            ->assertDontSee($answers[20]->body)
            ->assertSee('page=2', false);

        $this->get(route('questions.show', ['question' => $question, 'page' => 2]))
            ->assertOk()
            ->assertSee($answers[20]->body);
    }

    public function test_moderation_reports_are_paginated(): void
    {
        $author = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        for ($i = 1; $i <= 21; $i++) {
            $question = Question::create([
                'user_id' => $author->id,
                'title' => "Reported question number {$i}",
                'body' => 'This question has enough content for moderation tests.',
            ]);
            Report::create([
                'reporter_id' => $reporter->id,
                'reportable_type' => Question::class,
                'reportable_id' => $question->id,
                'reason' => $i === 1 ? 'First-page-exclusion-sentinel' : "Report reason number {$i}",
                'status' => 'pending',
                'created_at' => now()->addSeconds($i),
                'updated_at' => now()->addSeconds($i),
            ]);
        }

        $firstPage = $this->actingAs($moderator)->get(route('moderation'));
        $firstPage->assertOk()
            ->assertSee('data-report-id', false)
            ->assertSee('page=2', false)
            ->assertDontSee('First-page-exclusion-sentinel');

        $this->get(route('moderation', ['page' => 2]))
            ->assertOk()
            ->assertSee('First-page-exclusion-sentinel');
    }

    public function test_dismissed_report_can_be_submitted_again_with_an_updated_reason(): void
    {
        $author = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A question that can be reported again',
            'body' => 'This question remains visible after a report is dismissed.',
        ]);

        $this->actingAs($reporter)->post(route('reports.store'), [
            'type' => 'question',
            'id' => $question->id,
            'reason' => 'Initial report reason',
        ])->assertRedirect();

        $report = Report::firstOrFail();
        $this->actingAs($moderator)
            ->post(route('moderation.dismiss', $report))
            ->assertRedirect();

        $this->actingAs($reporter)->post(route('reports.store'), [
            'type' => 'question',
            'id' => $question->id,
            'reason' => 'Updated report reason',
        ])->assertRedirect();

        $this->assertSame(1, Report::count());
        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'reason' => 'Updated report reason',
            'status' => 'pending',
            'handled_by' => null,
        ]);
    }

    public function test_admin_can_change_user_role_and_audit_logs_are_recorded(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['name' => 'Sinh Viên Đổi Quyền', 'role' => 'student']);

        $this->actingAs($admin)
            ->patch(route('admin.users.role', $student), ['role' => 'teacher'])
            ->assertRedirect();

        $this->assertSame('teacher', $student->fresh()->role);
        $this->assertTrue($student->notifications()->where('data->type', 'role_changed')->exists());

        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'account.role_changed',
            'target_id' => $student->id,
        ]);

        // Self-role change is blocked
        $this->actingAs($admin)
            ->patch(route('admin.users.role', $admin), ['role' => 'student'])
            ->assertSessionHasErrors('account');

        // Lock & unlock write audit logs and appear on admin page
        $this->actingAs($admin)->patch(route('admin.users.lock', $student))->assertRedirect();
        $this->actingAs($admin)->patch(route('admin.users.unlock', $student))->assertRedirect();

        $this->assertSame(3, AuditLog::where('actor_id', $admin->id)->count());

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Nhật ký quản trị (Audit Log)')
            ->assertSee('Sinh Viên Đổi Quyền');
    }

    public function test_moderator_can_restore_hidden_content_and_moderation_audit_log_is_recorded(): void
    {
        $author = User::factory()->create(['reputation' => 30]);
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Bài viết kiểm tra quy trình ẩn và khôi phục',
            'body' => 'Nội dung bài viết đủ hai mươi ký tự hợp lệ.',
        ]);

        $this->actingAs($reporter)->post(route('reports.store'), [
            'type' => 'question',
            'id' => $question->id,
            'reason' => 'Nghi ngờ sai chuyên mục',
        ])->assertRedirect();

        $report = Report::firstOrFail();
        $this->actingAs($moderator)->post(route('moderation.hide', $report))->assertRedirect();
        $this->assertTrue($question->fresh()->is_hidden);

        // Hidden item shows up on moderation page with restore button
        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Bài đã thu hồi')
            ->assertSee($question->title)
            ->assertSee('Khôi phục')
            ->assertSee('Xóa vĩnh viễn');

        // Moderator restores content
        $this->actingAs($moderator)
            ->post(route('moderation.restore', ['type' => 'question', 'id' => $question->id]))
            ->assertRedirect();

        $this->assertFalse($question->fresh()->is_hidden);
        $this->assertTrue($author->notifications()->where('data->type', 'content_restored')->exists());
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'moderation.hidden',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'moderation.restored',
        ]);
    }

    public function test_moderator_can_permanently_delete_a_withdrawn_question_and_related_content(): void
    {
        Storage::fake('public');
        $author = User::factory()->create();
        $answerAuthor = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $visibleQuestion = Question::create([
            'user_id' => $author->id,
            'title' => 'A visible question that must not be deleted',
            'body' => 'Visible content must remain available.',
        ]);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A withdrawn question that can be permanently deleted',
            'body' => 'This withdrawn post has associated content to clean up.',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerAuthor->id,
            'body' => 'An answer that belongs to the withdrawn question.',
        ]);
        \App\Services\AcceptedAnswerService::toggle($question, $answer);
        $question->update(['is_hidden' => true]);

        $questionComment = $question->comments()->create([
            'user_id' => $reporter->id,
            'body' => 'A comment on the withdrawn question.',
        ]);
        $answerComment = $answer->comments()->create([
            'user_id' => $reporter->id,
            'body' => 'A comment on the withdrawn answer.',
        ]);
        $question->votes()->create(['user_id' => $reporter->id, 'value' => 1]);
        $answer->votes()->create(['user_id' => $author->id, 'value' => 1]);
        $questionComment->votes()->create(['user_id' => $answerAuthor->id, 'value' => 1]);
        $question->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Test report on question.',
        ]);
        $answerComment->reports()->create([
            'reporter_id' => $reporter->id,
            'reason' => 'Test report on comment.',
        ]);
        $mediaPath = "questions/{$question->id}/attachment.png";
        Storage::disk('public')->put($mediaPath, 'test image');
        $question->media()->create(['path' => $mediaPath, 'mime_type' => 'image/png']);

        $this->actingAs($author)
            ->delete(route('moderation.questions.destroy', $question))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->delete(route('moderation.questions.destroy', $visibleQuestion))
            ->assertStatus(409);
        $this->assertDatabaseHas('questions', ['id' => $visibleQuestion->id]);

        $this->delete(route('moderation.questions.destroy', $question))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã xóa vĩnh viễn bài đã thu hồi.');

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
        $this->assertDatabaseMissing('answers', ['id' => $answer->id]);
        $this->assertDatabaseMissing('comments', ['id' => $questionComment->id]);
        $this->assertDatabaseMissing('comments', ['id' => $answerComment->id]);
        $this->assertDatabaseMissing('votes', ['votable_type' => Question::class, 'votable_id' => $question->id]);
        $this->assertDatabaseMissing('votes', ['votable_type' => Answer::class, 'votable_id' => $answer->id]);
        $this->assertDatabaseMissing('votes', ['votable_type' => Comment::class, 'votable_id' => $questionComment->id]);
        $this->assertDatabaseMissing('reports', ['reportable_type' => Question::class, 'reportable_id' => $question->id]);
        $this->assertDatabaseMissing('reports', ['reportable_type' => Comment::class, 'reportable_id' => $answerComment->id]);
        $this->assertDatabaseMissing('question_media', ['question_id' => $question->id]);
        Storage::disk('public')->assertMissing($mediaPath);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'moderation.deleted',
            'target_id' => $question->id,
        ]);
        $this->assertSame(0, $author->fresh()->reputation);
        $this->assertSame(0, $answerAuthor->fresh()->reputation);
    }

    public function test_chat_blocking_banned_check_and_message_pagination_work(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $banned = User::factory()->create(['is_banned' => true]);

        // Create 35 messages so pagination returns 30 + has_more = true
        for ($i = 1; $i <= 35; $i++) {
            DirectMessage::create([
                'sender_id' => $alice->id,
                'receiver_id' => $bob->id,
                'body' => "Tin nhắn thứ {$i}",
            ]);
        }

        $firstPage = $this->actingAs($bob)->getJson(route('chat.messages', $alice));
        $firstPage->assertOk()
            ->assertJsonCount(30, 'messages')
            ->assertJsonPath('has_more', true);

        $oldestId = $firstPage->json('oldest_id');

        $secondPage = $this->actingAs($bob)->getJson(route('chat.messages', ['partner' => $alice->id, 'before_id' => $oldestId]));
        $secondPage->assertOk()
            ->assertJsonCount(5, 'messages')
            ->assertJsonPath('has_more', false);

        // Cannot send message to banned account
        $this->actingAs($alice)
            ->postJson(route('chat.send', $banned), ['body' => 'Xin chào'])
            ->assertStatus(422);

        // Block user prevents chat & friend requests
        $this->actingAs($alice)->postJson(route('chat.block', $bob))
            ->assertOk()
            ->assertJsonPath('is_blocked_by_me', true);

        $this->actingAs($bob)
            ->postJson(route('chat.send', $alice), ['body' => 'Nhắn sau khi bị chặn'])
            ->assertForbidden();

        $this->actingAs($bob)
            ->post(route('friends.request', $alice))
            ->assertSessionHas('error');

        // Unblock restores ability to chat
        $this->actingAs($alice)->deleteJson(route('chat.unblock', $bob))
            ->assertOk()
            ->assertJsonPath('is_blocked_by_me', false);

        $this->actingAs($bob)
            ->postJson(route('chat.send', $alice), ['body' => 'Nhắn lại bình thường'])
            ->assertOk();
    }

    public function test_storage_fallback_route_serves_public_files_and_blocks_traversal(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/test-avatar.txt', 'avatar-bytes');

        $this->get('/storage/avatars/test-avatar.txt')
            ->assertOk();

        $this->get('/storage/../../.env')
            ->assertNotFound();
    }
}
