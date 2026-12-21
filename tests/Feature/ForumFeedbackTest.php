<?php

namespace Tests\Feature;

use App\Models\{Answer, Question, Subject, User};
use App\Services\{AcceptedAnswerService, ReputationService, VoteService};
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ForumFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepting_an_answer_uses_one_consistent_pointer(): void
    {
        $asker = User::factory()->create();
        $firstAuthor = User::factory()->create();
        $secondAuthor = User::factory()->create();
        $question = $this->createQuestion($asker);
        $firstAnswer = $this->createAnswer($question, $firstAuthor);
        $secondAnswer = $this->createAnswer($question, $secondAuthor);

        $this->actingAs($asker)->post(route('answers.accept', $firstAnswer));
        $this->assertSame($firstAnswer->id, $question->fresh()->accepted_answer_id);

        $this->post(route('answers.accept', $secondAnswer));
        $this->assertSame($secondAnswer->id, $question->fresh()->accepted_answer_id);
        $this->assertSame(0, $firstAuthor->fresh()->reputation);
        $this->assertSame(10, $secondAuthor->fresh()->reputation);

        $this->post(route('answers.accept', $secondAnswer));
        $this->assertNull($question->fresh()->accepted_answer_id);
        $this->assertSame(0, $secondAuthor->fresh()->reputation);
        $this->assertSame(0, $asker->fresh()->reputation);
        $this->assertFalse(Schema::hasColumn('answers', 'is_accepted'));
    }

    public function test_database_rejects_an_accepted_answer_from_another_question(): void
    {
        $author = User::factory()->create();
        $firstQuestion = $this->createQuestion($author);
        $secondQuestion = $this->createQuestion($author);
        $answer = $this->createAnswer($secondQuestion, $author);

        $this->expectException(QueryException::class);
        $firstQuestion->update(['accepted_answer_id' => $answer->id]);
    }

    public function test_reputation_can_be_negative_and_vote_history_tracks_cancellation_and_change(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create(['reputation' => 20]);
        $question = $this->createQuestion($author);
        ReputationService::give($author, 1, 'earned');

        VoteService::cast($voter, $question, -1);
        $this->assertSame(-4, $author->fresh()->reputation);
        $this->assertSame(0, $author->fresh()->display_reputation);

        VoteService::cast($voter, $question, -1);
        VoteService::cast($voter, $question, -1);
        VoteService::cast($voter, $question, 1);

        $this->assertSame(6, $author->fresh()->reputation);
        $this->assertSame(6, (int) $author->reputationLogs()->sum('points'));
        $this->assertSame(1, $author->reputationLogs()->where('action', 'vote_cancelled')->count());
        $this->assertSame(1, $author->reputationLogs()->where('action', 'vote_changed')->count());
    }

    public function test_share_posts_and_answers_use_standard_upvote_and_downvote(): void
    {
        $author = User::factory()->create();
        $student = User::factory()->create(['reputation' => 20]);
        $share = $this->createQuestion($author);
        $share->update(['post_type' => 'share']);
        $answer = $this->createAnswer($share, $author);

        $this->actingAs($student)->post(route('votes.store'), [
            'type' => 'question',
            'id' => $share->id,
            'value' => 1,
        ])->assertRedirect();

        $this->actingAs($student)->post(route('votes.store'), [
            'type' => 'answer',
            'id' => $answer->id,
            'value' => 1,
        ])->assertRedirect();

        $this->assertSame(1, $share->fresh()->score);
        $this->assertSame(1, $answer->fresh()->score);
        $this->assertSame(10, $author->fresh()->reputation);
        $this->assertDatabaseHas('votes', [
            'user_id' => $student->id,
            'votable_type' => Question::class,
            'votable_id' => $share->id,
            'value' => 1,
        ]);
        $this->assertDatabaseHas('votes', [
            'user_id' => $student->id,
            'votable_type' => Answer::class,
            'votable_id' => $answer->id,
            'value' => 1,
        ]);

        // Even if score had drifted (e.g. from legacy Yes/No votes), voting self-heals score from votes table
        $share->update(['score' => -1]);
        $otherVoter = User::factory()->create();
        $this->actingAs($otherVoter)->post(route('votes.store'), [
            'type' => 'question',
            'id' => $share->id,
            'value' => 1,
        ])->assertRedirect();

        $this->assertSame(2, $share->fresh()->score);
    }

    public function test_comments_cannot_be_voted_on(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $question = $this->createQuestion($author);
        $comment = $question->comments()->create(['user_id' => $author->id, 'body' => 'Nice post!']);

        $this->actingAs($voter)->post(route('votes.store'), [
            'type' => 'comment',
            'id' => $comment->id,
            'value' => 1,
        ])->assertSessionHasErrors('type');
    }

    public function test_deleting_an_answer_author_clears_the_accepted_answer_reference(): void
    {
        $asker = User::factory()->create();
        $author = User::factory()->create();
        $question = $this->createQuestion($asker);
        $answer = $this->createAnswer($question, $author);

        AcceptedAnswerService::toggle($question, $answer);
        $this->assertSame(0, $asker->fresh()->reputation);

        AcceptedAnswerService::clearForUser($author);
        $author->delete();

        $this->assertNull($question->fresh()->accepted_answer_id);
        $this->assertSame(0, $asker->fresh()->reputation);
    }

    public function test_deleting_a_question_owner_cascades_through_its_accepted_answer(): void
    {
        $asker = User::factory()->create();
        $author = User::factory()->create();
        $question = $this->createQuestion($asker);
        $answer = $this->createAnswer($question, $author);
        AcceptedAnswerService::toggle($question, $answer);

        DB::transaction(function () use ($asker) {
            AcceptedAnswerService::clearForUser($asker);
            $asker->delete();
        });

        $this->assertModelMissing($question);
        $this->assertModelMissing($answer);
    }

    public function test_negative_reputation_is_displayed_as_zero_in_pages_and_statistics(): void
    {
        $user = User::factory()->create(['name' => 'Negative score member', 'reputation' => -5]);
        $this->createQuestion($user);

        $this->assertSame(0, $user->fresh()->display_reputation);
        $this->assertSame(0, DB::table('v_top_contributors')
            ->where('id', $user->id)
            ->value('display_reputation'));
        $this->get('/')->assertOk()->assertSee('★ 0');
        $this->get('/questions')->assertOk()->assertSee('★ 0');
        $this->get('/stats')->assertOk()->assertSee('Negative score member');
        $this->get(route('users.show', $user))->assertOk()->assertSee('Negative score member');
    }

    public function test_anti_spam_throttles_and_duplicate_guards_return_vietnamese_errors(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $question = $this->createQuestion($other);

        // Duplicate question title guard
        $this->actingAs($user)->post(route('questions.store'), [
            'title' => 'Câu hỏi kiểm tra trùng lặp tiêu đề',
            'body' => 'Nội dung câu hỏi đủ hai mươi ký tự hợp lệ.',
        ])->assertRedirect();

        $this->actingAs($user)
            ->from(route('questions.create'))
            ->post(route('questions.store'), [
                'title' => '  câu hỏi kiểm tra trùng lặp tiêu đề  ',
                'body' => 'Nội dung câu hỏi thứ hai đủ hai mươi ký tự hợp lệ.',
            ])
            ->assertRedirect(route('questions.create'))
            ->assertSessionHasErrors('title');

        // Duplicate answer body guard
        $this->actingAs($user)->post(route('answers.store', $question), [
            'body' => 'Câu trả lời hợp lệ đủ mười ký tự.',
        ])->assertRedirect();

        $this->actingAs($user)
            ->from(route('questions.show', $question))
            ->post(route('answers.store', $question), [
                'body' => 'Câu trả lời hợp lệ đủ mười ký tự.',
            ])
            ->assertRedirect(route('questions.show', $question))
            ->assertSessionHasErrors('body');

        // Duplicate comment guard
        $this->actingAs($user)->post(route('comments.store'), [
            'type' => 'question',
            'id' => $question->id,
            'body' => 'Bình luận đầu tiên',
        ])->assertRedirect();

        $this->actingAs($user)
            ->from(route('questions.show', $question))
            ->post(route('comments.store'), [
                'type' => 'question',
                'id' => $question->id,
                'body' => 'Bình luận đầu tiên',
            ])
            ->assertRedirect(route('questions.show', $question))
            ->assertSessionHasErrors('body');

        // Rate-limit throttle (5 questions / minute) renders friendly Vietnamese error
        for ($i = 2; $i <= 5; $i++) {
            $this->actingAs($user)->post(route('questions.store'), [
                'title' => "Câu hỏi test tần suất số {$i} hợp lệ",
                'body' => 'Nội dung câu hỏi đủ hai mươi ký tự hợp lệ.',
            ])->assertRedirect();
        }

        $this->actingAs($user)
            ->from(route('questions.create'))
            ->post(route('questions.store'), [
                'title' => 'Câu hỏi thứ sáu vượt quá giới hạn mỗi phút',
                'body' => 'Nội dung câu hỏi đủ hai mươi ký tự hợp lệ.',
            ])
            ->assertRedirect(route('questions.create'))
            ->assertSessionHasErrors('throttle');
    }

    public function test_reporting_and_moderation_prevent_self_report_hidden_target_and_double_penalty(): void
    {
        $author = User::factory()->create(['reputation' => 40]);
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = $this->createQuestion($author);

        // Cannot self-report
        $this->actingAs($author)
            ->from(route('questions.show', $question))
            ->post(route('reports.store'), [
                'type' => 'question',
                'id' => $question->id,
                'reason' => 'Tự báo cáo bài viết của mình.',
            ])
            ->assertRedirect(route('questions.show', $question))
            ->assertSessionHasErrors('report');

        // Valid report + duplicate report check
        $this->actingAs($reporter)
            ->post(route('reports.store'), [
                'type' => 'question',
                'id' => $question->id,
                'reason' => 'Nội dung vi phạm quy định diễn đàn.',
            ])
            ->assertRedirect();

        $this->actingAs($reporter)
            ->post(route('reports.store'), [
                'type' => 'question',
                'id' => $question->id,
                'reason' => 'Báo cáo lặp lại lần hai.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Bạn đã báo cáo nội dung này trước đó.');

        // Hiding twice must only deduct -20 once
        $report = \App\Models\Report::firstOrFail();
        $this->actingAs($moderator)->post(route('moderation.hide', $report), [
            'moderation_reason' => 'Nội dung vi phạm quy định diễn đàn.',
        ])->assertRedirect();
        $this->actingAs($moderator)->post(route('moderation.hide', $report), [
            'moderation_reason' => 'Nội dung vi phạm quy định diễn đàn.',
        ])->assertRedirect();

        $this->assertSame(20, $author->fresh()->reputation);
        $this->assertTrue($question->fresh()->is_hidden);

        // Cannot report already-hidden content
        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)
            ->post(route('reports.store'), [
                'type' => 'question',
                'id' => $question->id,
                'reason' => 'Báo cáo bài đã bị ẩn.',
            ])
            ->assertNotFound();
    }

    private function createQuestion(User $user): Question
    {
        $subject = Subject::create([
            'code' => fake()->unique()->bothify('??###'),
            'name' => fake()->word(),
        ]);

        return Question::create([
            'user_id' => $user->id,
            'subject_id' => $subject->id,
            'title' => 'A question title',
            'body' => 'A question body with enough detail.',
        ]);
    }

    private function createAnswer(Question $question, User $user): Answer
    {
        return Answer::create([
            'question_id' => $question->id,
            'user_id' => $user->id,
            'body' => 'An answer with enough detail.',
        ]);
    }
}
