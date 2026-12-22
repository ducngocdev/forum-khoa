<?php

namespace Tests\Feature;

use App\Models\{Answer, Question, Report, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationAppealTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_owner_can_appeal_and_different_moderator_restores_content_and_refunds_penalty_once(): void
    {
        $author = User::factory()->create(['reputation' => 20]);
        $answerer = User::factory()->create();
        $reporter = User::factory()->create();
        $originalModerator = User::factory()->create(['role' => 'moderator']);
        $reviewer = User::factory()->create(['role' => 'admin']);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A question whose moderation can be appealed',
            'body' => 'Question content with enough detail for a moderation appeal test.',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerer->id,
            'body' => 'An answer that was accepted before the question was hidden.',
        ]);
        $this->actingAs($author)->post(route('answers.accept', $answer))->assertRedirect();
        $acceptedAt = $question->fresh()->accepted_at;
        $this->assertSame(20, $author->fresh()->reputation);
        $this->assertSame(10, $answerer->fresh()->reputation);
        $report = Report::create([
            'reporter_id' => $reporter->id,
            'reportable_type' => Question::class,
            'reportable_id' => $question->id,
            'reason' => 'Reported question for appeal test',
            'status' => 'pending',
        ]);

        $this->actingAs($originalModerator)
            ->post(route('moderation.hide', $report), [
                'moderation_reason' => 'Nội dung vi phạm quy định diễn đàn.',
            ])
            ->assertRedirect();
        $this->assertSame(0, $author->fresh()->reputation);
        $this->assertNull($question->fresh()->accepted_answer_id);
        $this->assertSame(0, $answerer->fresh()->reputation);

        $this->actingAs($author)
            ->get(route('appeals.index'))
            ->assertOk()
            ->assertSee($question->title)
            ->assertSee('Gửi khiếu nại');

        $this->post(route('appeals.store'), [
            'type' => 'question',
            'id' => $question->id,
            'reason' => 'Nội dung này không vi phạm quy định học thuật.',
        ])->assertRedirect();

        $appeal = $author->moderationAppeals()->firstOrFail();
        $this->actingAs($originalModerator)
            ->post(route('moderation.appeals.approve', $appeal), [
                'decision_reason' => 'Đồng ý khôi phục nội dung.',
            ])
            ->assertForbidden();

        $this->actingAs($reviewer)
            ->post(route('moderation.appeals.approve', $appeal), [
                'decision_reason' => 'Nội dung không vi phạm quy định.',
            ])
            ->assertRedirect();

        $this->assertFalse($question->fresh()->is_hidden);
        $this->assertSame($answer->id, $question->fresh()->accepted_answer_id);
        $this->assertSame($acceptedAt->toDateTimeString(), $question->fresh()->accepted_at->toDateTimeString());
        $this->assertSame(20, $author->fresh()->reputation);
        $this->assertSame(10, $answerer->fresh()->reputation);
        $this->assertSame('approved', $appeal->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'moderation.restored',
            'target_type' => Question::class,
            'target_id' => $question->id,
        ]);

        $this->post(route('moderation.restore', ['type' => 'question', 'id' => $question->id]))
            ->assertRedirect();
        $this->assertSame(20, $author->fresh()->reputation);
    }

    public function test_another_member_cannot_appeal_hidden_content(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = Question::create([
            'user_id' => $owner->id,
            'title' => 'A hidden question owned by another member',
            'body' => 'Question content with enough detail for ownership authorization.',
            'is_hidden' => true,
        ]);

        $this->actingAs($otherUser)
            ->post(route('appeals.store'), [
                'type' => 'question',
                'id' => $question->id,
                'reason' => 'Tôi muốn khiếu nại nội dung này.',
            ])
            ->assertForbidden();
    }
}
