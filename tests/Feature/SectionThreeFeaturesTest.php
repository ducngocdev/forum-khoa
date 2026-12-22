<?php

namespace Tests\Feature;

use App\Models\{Answer, AuditLog, Comment, DirectMessage, Question, Report, User, Vote};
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

    public function test_live_search_suggestions_match_single_characters_and_paginate_four_visible_questions(): void
    {
        $user = User::factory()->create();

        for ($i = 1; $i <= 7; $i++) {
            Question::create([
                'user_id' => $user->id,
                'title' => "Question containing L {$i}",
                'body' => "Searchable body {$i}",
            ]);
        }

        Question::create([
            'user_id' => $user->id,
            'title' => 'Hidden L question',
            'body' => 'This hidden question must not appear.',
            'is_hidden' => true,
        ]);

        $firstPage = $this->getJson(route('questions.search-suggestions', ['q' => 'L']));
        $firstPage
            ->assertOk()
            ->assertJsonCount(4, 'items')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('last_page', 2)
            ->assertJsonStructure(['items' => [['title', 'excerpt', 'url']]])
            ->assertJsonMissing(['title' => 'Hidden L question']);

        $secondPage = $this->getJson(route('questions.search-suggestions', ['q' => 'L', 'page' => 2]));
        $secondPage
            ->assertOk()
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('last_page', 2)
            ->assertJsonMissing(['title' => 'Hidden L question']);

        $this->assertNotEquals($firstPage->json('items'), $secondPage->json('items'));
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

        for ($i = 1; $i <= 5; $i++) {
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
            ->assertDontSee('Showing 1 to 4 of')
            ->assertSee('flex-nowrap', false)
            ->assertSee('gap-0.5', false)
            ->assertSee('h-6 w-6', false)
            ->assertDontSee('First-page-exclusion-sentinel');

        $this->get(route('moderation', ['page' => 2]))
            ->assertOk()
            ->assertSee('First-page-exclusion-sentinel');
    }

    public function test_moderation_panels_paginate_independently(): void
    {
        $author = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        for ($i = 1; $i <= 5; $i++) {
            $question = Question::create([
                'user_id' => $author->id,
                'title' => "Panel question {$i}",
                'body' => 'Enough body text for a moderation panel pagination test.',
                'is_hidden' => true,
                'created_at' => now()->addSeconds($i),
                'updated_at' => now()->addSeconds($i),
            ]);

            Report::create([
                'reporter_id' => $reporter->id,
                'reportable_type' => Question::class,
                'reportable_id' => $question->id,
                'reason' => "Panel report {$i}",
                'status' => 'pending',
                'created_at' => now()->addSeconds($i),
                'updated_at' => now()->addSeconds($i),
            ]);

            Vote::create([
                'user_id' => User::factory()->create(['name' => "Voter {$i}"])->id,
                'votable_type' => Question::class,
                'votable_id' => $question->id,
                'value' => 1,
                'is_suspicious' => true,
                'suspicion_reasons' => ['rapid_burst'],
                'created_at' => now()->addSeconds($i),
                'updated_at' => now()->addSeconds($i),
            ]);

            AuditLog::create([
                'actor_id' => $moderator->id,
                'action' => 'moderation.hidden',
                'target_label' => "Panel audit {$i}",
                'created_at' => now()->addSeconds($i),
                'updated_at' => now()->addSeconds($i),
            ]);
        }

        $this->actingAs($moderator)
            ->get(route('moderation', [
                'page' => 2,
                'hidden_page' => 2,
                'suspicious_page' => 2,
                'audit_page' => 2,
            ]))
            ->assertOk()
            ->assertSee('Panel report 1')
            ->assertDontSee('Panel report 5')
            ->assertSee('Panel question 1')
            ->assertDontSee('Panel question 5')
            ->assertSee('Voter 1')
            ->assertDontSee('Voter 5')
            ->assertSee('Panel audit 1')
            ->assertDontSee('Panel audit 5');
    }

    public function test_hidden_moderation_items_are_not_truncated_before_pagination(): void
    {
        $author = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        for ($i = 1; $i <= 17; $i++) {
            Question::create([
                'user_id' => $author->id,
                'title' => "Hidden panel item {$i}",
                'body' => 'Hidden question used to verify moderation pagination.',
                'is_hidden' => true,
                'created_at' => now()->addSeconds($i),
                'updated_at' => now()->addSeconds($i),
            ]);
        }

        $this->actingAs($moderator)
            ->get(route('moderation', ['hidden_page' => 5]))
            ->assertOk()
            ->assertSee('Hidden panel item 1')
            ->assertDontSee('Hidden panel item 5');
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
        $this->actingAs($moderator)->post(route('moderation.hide', $report), [
            'moderation_reason' => 'Nội dung vi phạm quy định diễn đàn.',
        ])->assertRedirect();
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

    public function test_moderator_can_permanently_delete_withdrawn_direct_message_and_other_hidden_types(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        $visibleMessage = \App\Models\DirectMessage::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'body' => 'Visible direct message',
            'is_hidden' => false,
        ]);

        $hiddenMessage = \App\Models\DirectMessage::create([
            'sender_id' => $sender->id,
            'receiver_id' => $receiver->id,
            'body' => 'Hidden direct message to delete',
            'is_hidden' => true,
        ]);

        Report::create([
            'reporter_id' => $receiver->id,
            'reportable_type' => \App\Models\DirectMessage::class,
            'reportable_id' => $hiddenMessage->id,
            'reason' => 'Spam',
            'status' => 'resolved',
            'handled_by' => $moderator->id,
        ]);

        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Xóa nhanh toàn bộ')
            ->assertSee(route('moderation.hidden.destroy', ['type' => 'message', 'id' => $hiddenMessage->id]));

        $this->actingAs($sender)
            ->delete(route('moderation.hidden.destroy', ['type' => 'message', 'id' => $hiddenMessage->id]))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->delete(route('moderation.hidden.destroy', ['type' => 'message', 'id' => $visibleMessage->id]))
            ->assertStatus(409);

        $this->actingAs($moderator)
            ->delete(route('moderation.hidden.destroy', ['type' => 'message', 'id' => $hiddenMessage->id]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã xóa vĩnh viễn tin nhắn riêng đã thu hồi.');

        $this->assertDatabaseMissing('direct_messages', ['id' => $hiddenMessage->id]);
        $this->assertDatabaseHas('direct_messages', ['id' => $visibleMessage->id]);
        $this->assertDatabaseMissing('reports', [
            'reportable_type' => \App\Models\DirectMessage::class,
            'reportable_id' => $hiddenMessage->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'moderation.deleted',
            'target_id' => $hiddenMessage->id,
        ]);
    }

    public function test_moderator_can_bulk_delete_all_withdrawn_content(): void
    {
        $author = User::factory()->create();
        $receiver = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        $visibleQuestion = Question::create([
            'user_id' => $author->id,
            'title' => 'Visible question stays',
            'body' => 'Visible body',
            'is_hidden' => false,
        ]);
        $hiddenQuestion = Question::create([
            'user_id' => $author->id,
            'title' => 'Hidden question removed',
            'body' => 'Hidden body',
            'is_hidden' => true,
        ]);
        $hiddenAnswer = Answer::create([
            'question_id' => $visibleQuestion->id,
            'user_id' => $author->id,
            'body' => 'Hidden answer removed',
            'is_hidden' => true,
        ]);
        $hiddenComment = $visibleQuestion->comments()->create([
            'user_id' => $author->id,
            'body' => 'Hidden comment removed',
            'is_hidden' => true,
        ]);
        $hiddenMessage = \App\Models\DirectMessage::create([
            'sender_id' => $author->id,
            'receiver_id' => $receiver->id,
            'body' => 'Hidden message removed',
            'is_hidden' => true,
        ]);

        $this->actingAs($author)
            ->delete(route('moderation.hidden.destroyAll'))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->delete(route('moderation.hidden.destroyAll'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã xóa vĩnh viễn toàn bộ 4 nội dung đã thu hồi.');

        $this->assertDatabaseHas('questions', ['id' => $visibleQuestion->id]);
        $this->assertDatabaseMissing('questions', ['id' => $hiddenQuestion->id]);
        $this->assertDatabaseMissing('answers', ['id' => $hiddenAnswer->id]);
        $this->assertDatabaseMissing('comments', ['id' => $hiddenComment->id]);
        $this->assertDatabaseMissing('direct_messages', ['id' => $hiddenMessage->id]);
    }

    public function test_moderator_can_delete_individual_and_all_audit_logs(): void
    {
        $user = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        $firstLog = \App\Models\AuditLog::record($moderator, 'moderation.deleted', null, 'Log 1', 'Reason 1');
        $secondLog = \App\Models\AuditLog::record($moderator, 'moderation.hidden', null, 'Log 2', 'Reason 2');
        $otherLog = \App\Models\AuditLog::record($moderator, 'role.changed', null, 'Non moderation log', 'Role change');

        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee(route('moderation.auditLogs.destroyAll'))
            ->assertSee(route('moderation.auditLogs.destroy', $firstLog));

        $this->actingAs($user)
            ->delete(route('moderation.auditLogs.destroy', $firstLog))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->delete(route('moderation.auditLogs.destroy', $otherLog))
            ->assertNotFound();

        $this->actingAs($moderator)
            ->delete(route('moderation.auditLogs.destroy', $firstLog))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã xóa nhật ký kiểm duyệt.');

        $this->assertDatabaseMissing('audit_logs', ['id' => $firstLog->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $secondLog->id]);

        $this->actingAs($moderator)
            ->delete(route('moderation.auditLogs.destroyAll'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã xóa vĩnh viễn toàn bộ 1 nhật ký kiểm duyệt.');

        $this->assertDatabaseMissing('audit_logs', ['id' => $secondLog->id]);
        $this->assertDatabaseHas('audit_logs', ['id' => $otherLog->id]);
    }

    public function test_owner_or_moderator_can_withdraw_restore_and_permanently_delete_a_book(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        $book = \App\Models\Book::create([
            'user_id' => $owner->id,
            'title' => 'Giáo trình Laravel cơ bản',
            'author' => 'Nguyễn Văn A',
            'condition' => 'good',
            'price' => 50000,
            'type' => 'sale',
            'status' => 'available',
        ]);

        $this->actingAs($other)
            ->post(route('books.withdraw', $book))
            ->assertForbidden();

        $this->actingAs($moderator)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('Lý do ẩn');

        $this->actingAs($owner)
            ->post(route('books.withdraw', $book))
            ->assertRedirect(route('books.index'))
            ->assertSessionHas('status', 'book-withdrawn');

        $this->assertTrue($book->fresh()->is_hidden);

        $this->actingAs($owner)
            ->get(route('books.index'))
            ->assertOk()
            ->assertDontSee($book->title);

        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Bài đăng sách')
            ->assertSee($book->title);

        $this->actingAs($moderator)
            ->post(route('moderation.restore', ['type' => 'book', 'id' => $book->id]))
            ->assertRedirect();

        $this->assertFalse($book->fresh()->is_hidden);

        $this->actingAs($moderator)
            ->post(route('books.withdraw', $book), ['book_id' => $book->id])
            ->assertSessionHasErrors('moderation_reason');

        $this->actingAs($moderator)
            ->post(route('books.withdraw', $book), [
                'moderation_reason' => 'Bài đăng không phù hợp quy định.',
            ])
            ->assertRedirect(route('books.index'));
        $this->assertTrue($owner->notifications()->where('data->type', 'content_removed')->exists());

        $this->actingAs($moderator)
            ->delete(route('moderation.hidden.destroy', ['type' => 'book', 'id' => $book->id]))
            ->assertRedirect()
            ->assertSessionHas('status', 'Đã xóa vĩnh viễn bài đăng sách đã thu hồi.');

        $this->assertDatabaseMissing('books', ['id' => $book->id]);
    }

    public function test_user_can_upload_multiple_images_video_and_document_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $image1 = \Illuminate\Http\UploadedFile::fake()->create('photo1.png', 100, 'image/png');
        $image2 = \Illuminate\Http\UploadedFile::fake()->create('photo2.jpg', 100, 'image/jpeg');
        $video = \Illuminate\Http\UploadedFile::fake()->create('demo.mp4', 200, 'video/mp4');
        $pdf = \Illuminate\Http\UploadedFile::fake()->create('de_cuong_mon_hoc.pdf', 150, 'application/pdf');
        $txt = \Illuminate\Http\UploadedFile::fake()->create('ghi_chu.txt', 10, 'text/plain');

        $response = $this->actingAs($user)->post(route('questions.store'), [
            'post_type' => 'share',
            'title' => 'Bài đăng có nhiều ảnh, video và tài liệu',
            'body' => 'Nội dung chi tiết kèm nhiều tệp đính kèm.',
            'attachments' => [$image1, $image2, $video, $pdf, $txt],
        ]);

        $question = Question::where('title', 'Bài đăng có nhiều ảnh, video và tài liệu')->firstOrFail();
        $response->assertRedirect(route('questions.show', $question));

        $this->assertCount(5, $question->media);
        $this->assertDatabaseHas('question_media', [
            'question_id' => $question->id,
            'original_name' => 'de_cuong_mon_hoc.pdf',
        ]);

        $this->actingAs($user)
            ->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('de_cuong_mon_hoc.pdf')
            ->assertSee('ghi_chu.txt')
            ->assertSee('Tải về ↓');
    }
}
