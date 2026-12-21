<?php

namespace Tests\Feature;

use App\Models\{AuditLog, Book, Question, Report, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawnContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_moderator_reason_is_required_and_owner_can_view_withdrawn_question(): void
    {
        $owner = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $otherUser = User::factory()->create();
        $question = Question::create([
            'user_id' => $owner->id,
            'title' => 'Bài viết bị thu hồi',
            'body' => 'Nội dung này chỉ chủ bài và kiểm duyệt viên được xem.',
        ]);
        $report = Report::create([
            'reporter_id' => $reporter->id,
            'reportable_type' => Question::class,
            'reportable_id' => $question->id,
            'reason' => 'Báo cáo nội dung vi phạm.',
            'status' => 'pending',
        ]);

        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Báo cáo nội dung vi phạm.')
            ->assertSee('Xem nội dung để kiểm tra')
            ->assertSee('Ẩn nội dung')
            ->assertSee('Lý do ẩn');

        $this->actingAs($moderator)
            ->from(route('moderation'))
            ->post(route('moderation.hide', $report), ['report_id' => $report->id])
            ->assertSessionHasErrors('moderation_reason');
        $this->assertFalse($question->fresh()->is_hidden);
        $this->get(route('moderation'))
            ->assertOk()
            ->assertSee('open >', false)
            ->assertSee('name="moderation_reason"', false);

        $reason = 'Bài viết vi phạm quy định diễn đàn.';
        $this->actingAs($moderator)
            ->post(route('moderation.hide', $report), ['moderation_reason' => $reason])
            ->assertRedirect();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'moderation.hidden',
            'target_type' => Question::class,
            'target_id' => $question->id,
            'reason' => $reason,
        ]);
        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Lý do thu hồi:')
            ->assertSee($reason);
        $notification = $owner->notifications()->where('data->type', 'content_removed')->firstOrFail();
        $this->assertSame(route('withdrawn.show', ['type' => 'question', 'id' => $question->id]), $notification->data['url']);
        $this->assertStringContainsString($reason, $notification->data['message']);

        $this->actingAs($owner)
            ->get(route('withdrawn.show', ['type' => 'question', 'id' => $question->id]))
            ->assertOk()
            ->assertSee($question->title)
            ->assertSee($question->body)
            ->assertSee('Lý do ẩn:')
            ->assertSee($reason);
        $this->actingAs($otherUser)
            ->get(route('withdrawn.show', ['type' => 'question', 'id' => $question->id]))
            ->assertNotFound();
        $this->get(route('questions.show', $question))->assertNotFound();
    }

    public function test_book_reports_notify_owner_and_moderator_and_moderator_withdrawal_records_reason(): void
    {
        $owner = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'admin']);
        $book = Book::create([
            'user_id' => $owner->id,
            'title' => 'Giáo trình bị báo cáo',
            'description' => 'Thông tin sách cần được kiểm tra.',
            'condition' => 'good',
            'price' => 10000,
            'type' => 'sale',
            'status' => 'available',
        ]);

        $this->actingAs($reporter)
            ->get(route('books.index'))
            ->assertOk()
            ->assertSee('Lý do báo cáo')
            ->assertSee('value="book"', false);

        $this->actingAs($reporter)->post(route('reports.store'), [
            'type' => 'book',
            'id' => $book->id,
            'reason' => 'Thông tin sách không chính xác.',
        ])->assertRedirect();

        $this->assertTrue($owner->notifications()->where('data->type', 'reported')->exists());
        $this->assertTrue($moderator->notifications()->where('data->type', 'moderation_report')->exists());

        $reason = 'Bài đăng sách vi phạm quy định.';
        $report = Report::where('reportable_type', Book::class)
            ->where('reportable_id', $book->id)
            ->firstOrFail();
        $this->actingAs($moderator)
            ->post(route('moderation.hide', $report))
            ->assertSessionHasErrors('moderation_reason');
        $this->actingAs($moderator)
            ->post(route('moderation.hide', $report), ['moderation_reason' => $reason])
            ->assertRedirect();

        $this->assertTrue($book->fresh()->is_hidden);
        $this->assertSame('resolved', $report->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'moderation.hidden',
            'target_type' => Book::class,
            'target_id' => $book->id,
            'reason' => $reason,
        ]);
        $this->actingAs($owner)
            ->get(route('withdrawn.show', ['type' => 'book', 'id' => $book->id]))
            ->assertOk()
            ->assertSee($book->title)
            ->assertSee('Lý do ẩn:')
            ->assertSee($reason);
    }
}
