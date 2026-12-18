<?php

namespace Tests\Feature;

use App\Models\{Answer, Question};
use App\Models\Subject;
use App\Models\User;
use App\Models\Vote;
use App\Services\VoteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class VoteInteractionTest extends TestCase
{
    use RefreshDatabase;

    public function test_vote_request_returns_updated_score_and_toggle_state_as_json(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $question = $this->createQuestion($author);

        $this->actingAs($voter)
            ->postJson(route('votes.store'), [
                'type' => 'question',
                'id' => $question->id,
                'value' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('score', 1)
            ->assertJsonPath('user_vote', 1)
            ->assertJsonPath('is_suspicious', false);

        $this->postJson(route('votes.store'), [
            'type' => 'question',
            'id' => $question->id,
            'value' => 1,
        ])
            ->assertOk()
            ->assertJsonPath('score', 0)
            ->assertJsonPath('user_vote', null);
    }

    public function test_failed_vote_returns_json_error_without_changing_score(): void
    {
        $author = User::factory()->create();
        $question = $this->createQuestion($author);

        $this->actingAs($author)
            ->postJson(route('votes.store'), [
                'type' => 'question',
                'id' => $question->id,
                'value' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Bạn không thể bình chọn bài của chính mình.');

        $this->assertSame(0, $question->fresh()->score);
    }

    public function test_hidden_content_cannot_be_voted_on(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $question = $this->createQuestion($author);
        $question->update(['is_hidden' => true]);

        $this->actingAs($voter)
            ->postJson(route('votes.store'), [
                'type' => 'question',
                'id' => $question->id,
                'value' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Không thể bình chọn nội dung đã bị ẩn.');

        $this->assertSame(0, $question->fresh()->score);
        $this->assertDatabaseCount('votes', 0);
    }

    public function test_vote_hourly_limit_counts_cancellations_as_attempts(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $question = $this->createQuestion($author);
        RateLimiter::clear('forum-vote:' . $voter->id);

        for ($i = 0; $i < VoteService::MAX_PER_HOUR; $i++) {
            VoteService::cast($voter, $question, 1);
        }

        try {
            VoteService::cast($voter, $question, 1);
            $this->fail('A vote beyond the hourly attempt limit should be rejected.');
        } catch (\DomainException $exception) {
            $this->assertSame('Bạn bình chọn quá nhanh, hãy thử lại sau.', $exception->getMessage());
        }
    }

    public function test_suspicious_votes_do_not_change_content_score(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $questions = [];

        for ($i = 0; $i < VoteService::RING_LIMIT + 1; $i++) {
            $questions[] = $this->createQuestion($author);
        }

        foreach ($questions as $question) {
            VoteService::cast($voter, $question, 1);
        }

        $suspiciousVote = Vote::where('votable_id', $questions[VoteService::RING_LIMIT]->id)
            ->where('votable_type', Question::class)
            ->firstOrFail();

        $this->assertSame(1, (int) $suspiciousVote->is_suspicious);
        $this->assertContains('author_concentration', $suspiciousVote->suspicion_reasons);
        $this->assertSame(0, $questions[VoteService::RING_LIMIT]->fresh()->score);
    }

    public function test_rapid_vote_burst_is_flagged_and_excluded_from_score(): void
    {
        $voter = User::factory()->create();
        RateLimiter::clear('forum-vote:' . $voter->id);
        RateLimiter::clear('forum-vote-burst:' . $voter->id);
        $questions = [];

        for ($i = 0; $i <= VoteService::MAX_PER_MINUTE; $i++) {
            $questions[] = $this->createQuestion(User::factory()->create());
        }

        foreach (array_slice($questions, 0, VoteService::MAX_PER_MINUTE) as $question) {
            VoteService::cast($voter, $question, 1);
        }

        $this->actingAs($voter)
            ->postJson(route('votes.store'), [
                'type' => 'question',
                'id' => $questions[VoteService::MAX_PER_MINUTE]->id,
                'value' => 1,
            ])
            ->assertOk()
            ->assertJsonPath('score', 0)
            ->assertJsonPath('is_suspicious', true)
            ->assertJsonPath('message', 'Phiếu đã được ghi nhận nhưng đang chờ kiểm duyệt, chưa tính vào điểm.');

        $suspiciousVote = Vote::where('votable_id', $questions[VoteService::MAX_PER_MINUTE]->id)
            ->where('votable_type', Question::class)
            ->firstOrFail();

        $this->assertSame(1, (int) $suspiciousVote->is_suspicious);
        $this->assertContains('rapid_burst', $suspiciousVote->suspicion_reasons);
        $this->assertSame(0, $questions[VoteService::MAX_PER_MINUTE]->fresh()->score);
    }

    public function test_reciprocal_positive_votes_are_flagged_and_excluded_from_reputation(): void
    {
        $voter = User::factory()->create();
        $author = User::factory()->create();
        $voterQuestion = $this->createQuestion($voter);
        $firstAuthorQuestion = $this->createQuestion($author);
        $secondAuthorQuestion = $this->createQuestion($author);

        VoteService::cast($author, $voterQuestion, 1);
        VoteService::cast($voter, $firstAuthorQuestion, 1);
        VoteService::cast($voter, $secondAuthorQuestion, 1);

        $suspiciousVote = Vote::where('votable_id', $secondAuthorQuestion->id)
            ->where('votable_type', Question::class)
            ->firstOrFail();

        $this->assertSame(1, (int) $suspiciousVote->is_suspicious);
        $this->assertContains('reciprocal_voting', $suspiciousVote->suspicion_reasons);
        $this->assertSame(0, $secondAuthorQuestion->fresh()->score);
        $this->assertSame(5, $author->fresh()->reputation);
    }

    public function test_moderators_can_see_why_a_vote_was_flagged(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $questions = [];

        for ($i = 0; $i <= VoteService::RING_LIMIT; $i++) {
            $questions[] = $this->createQuestion($author);
        }

        foreach ($questions as $question) {
            VoteService::cast($voter, $question, 1);
        }

        $suspiciousVote = Vote::where('votable_type', Question::class)
            ->where('votable_id', $questions[VoteService::RING_LIMIT]->id)
            ->firstOrFail();

        $this->actingAs($moderator)
            ->get(route('moderation'))
            ->assertOk()
            ->assertSee('Tài khoản dồn nhiều phiếu cho cùng một tác giả trong 24 giờ.')
            ->assertSee(route('moderation.votes.approve', $suspiciousVote), false)
            ->assertSee(route('moderation.votes.destroy', $suspiciousVote), false);
    }

    public function test_moderator_can_approve_suspicious_vote_and_apply_points_once(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        [$question, $vote] = $this->createAuthorConcentrationVote($author, $voter);

        $this->actingAs($moderator)
            ->from(route('moderation'))
            ->post(route('moderation.votes.approve', $vote))
            ->assertRedirect(route('moderation'))
            ->assertSessionHas('status', 'Đã duyệt phiếu; điểm bài viết và điểm uy tín đã được cập nhật.');

        $this->assertFalse($vote->fresh()->is_suspicious);
        $this->assertNull($vote->fresh()->suspicion_reasons);
        $this->assertSame(1, $question->fresh()->score);
        $this->assertSame(30, $author->fresh()->reputation);
        $this->assertDatabaseHas('reputation_logs', [
            'user_id' => $author->id,
            'action' => 'vote_approved',
            'points' => 5,
            'source_id' => $question->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'moderation.vote_approved',
            'target_id' => $vote->id,
        ]);

        $this->from(route('moderation'))
            ->post(route('moderation.votes.approve', $vote))
            ->assertSessionHas('error', 'Phiếu này đã được xử lý trước đó.');
        $this->assertSame(30, $author->fresh()->reputation);
    }

    public function test_moderator_can_remove_suspicious_vote_without_changing_reputation(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        [$question, $vote] = $this->createAuthorConcentrationVote($author, $voter);

        $this->actingAs($moderator)
            ->from(route('moderation'))
            ->delete(route('moderation.votes.destroy', $vote))
            ->assertRedirect(route('moderation'))
            ->assertSessionHas('status', 'Đã loại bỏ phiếu nghi vấn; phiếu không được tính điểm.');

        $this->assertDatabaseMissing('votes', ['id' => $vote->id]);
        $this->assertSame(25, $author->fresh()->reputation);
        $this->assertSame(0, $question->fresh()->score);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $moderator->id,
            'action' => 'moderation.vote_removed',
            'target_id' => $vote->id,
        ]);
    }

    public function test_approving_suspicious_downvote_deducts_reputation(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create(['reputation' => 20]);
        $moderator = User::factory()->create(['role' => 'moderator']);
        [$question, $vote] = $this->createAuthorConcentrationVote($author, $voter, -1);

        $this->actingAs($moderator)
            ->post(route('moderation.votes.approve', $vote))
            ->assertRedirect();

        $this->assertSame(-1, $question->fresh()->score);
        $this->assertSame(-30, $author->fresh()->reputation);
        $this->assertDatabaseHas('reputation_logs', [
            'user_id' => $author->id,
            'action' => 'vote_approved',
            'points' => -5,
            'source_id' => $question->id,
        ]);
    }

    public function test_withdrawing_question_revokes_net_vote_reputation(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $question = $this->createQuestion($author);

        VoteService::cast($voter, $question, 1);
        $this->assertSame(5, $author->fresh()->reputation);

        $this->actingAs($author)
            ->delete(route('questions.destroy', $question))
            ->assertRedirect(route('questions.index'));

        $this->assertTrue($question->fresh()->is_hidden);
        $this->assertSame(0, $author->fresh()->reputation);
        $this->assertDatabaseHas('reputation_logs', [
            'user_id' => $author->id,
            'action' => 'content_withdrawn',
            'points' => -5,
            'source_type' => Question::class,
            'source_id' => $question->id,
        ]);
    }

    public function test_withdrawing_answer_revokes_net_vote_reputation(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $question = $this->createQuestion(User::factory()->create());
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $author->id,
            'body' => 'Câu trả lời này nhận được phiếu bầu.',
        ]);

        VoteService::cast($voter, $answer, 1);
        $this->assertSame(5, $author->fresh()->reputation);

        $this->actingAs($author)
            ->delete(route('answers.destroy', $answer))
            ->assertRedirect();

        $this->assertTrue($answer->fresh()->is_hidden);
        $this->assertSame(0, $author->fresh()->reputation);
        $this->assertDatabaseHas('reputation_logs', [
            'user_id' => $author->id,
            'action' => 'content_withdrawn',
            'points' => -5,
            'source_type' => Answer::class,
            'source_id' => $answer->id,
        ]);
    }

    public function test_restoring_withdrawn_question_restores_vote_reputation_once(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = $this->createQuestion($author);

        VoteService::cast($voter, $question, 1);
        $this->actingAs($author)->delete(route('questions.destroy', $question));
        $this->assertSame(0, $author->fresh()->reputation);

        $this->actingAs($moderator)
            ->post(route('moderation.restore', ['type' => 'question', 'id' => $question->id]))
            ->assertRedirect();

        $this->assertFalse($question->fresh()->is_hidden);
        $this->assertSame(5, $author->fresh()->reputation);

        $this->post(route('moderation.restore', ['type' => 'question', 'id' => $question->id]));
        $this->assertSame(5, $author->fresh()->reputation);
    }

    public function test_restoring_withdrawn_answer_restores_vote_reputation(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = $this->createQuestion(User::factory()->create());
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $author->id,
            'body' => 'Câu trả lời này nhận được phiếu bầu.',
        ]);

        VoteService::cast($voter, $answer, 1);
        $this->actingAs($author)->delete(route('answers.destroy', $answer));
        $this->assertSame(0, $author->fresh()->reputation);

        $this->actingAs($moderator)
            ->post(route('moderation.restore', ['type' => 'answer', 'id' => $answer->id]))
            ->assertRedirect();

        $this->assertFalse($answer->fresh()->is_hidden);
        $this->assertSame(5, $author->fresh()->reputation);
    }

    public function test_non_moderator_cannot_resolve_suspicious_vote(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $student = User::factory()->create();
        [, $vote] = $this->createAuthorConcentrationVote($author, $voter);

        $this->actingAs($student)
            ->post(route('moderation.votes.approve', $vote))
            ->assertForbidden();

        $this->assertTrue($vote->fresh()->is_suspicious);
    }

    public function test_signed_in_question_feed_renders_ajax_vote_controls(): void
    {
        $author = User::factory()->create();
        $voter = User::factory()->create();
        $this->createQuestion($author);

        $this->actingAs($voter)
            ->get(route('questions.index'))
            ->assertOk()
            ->assertSee('data-vote-form', false)
            ->assertSee('data-vote-score', false);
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

    /**
     * @return array{0: Question, 1: Vote}
     */
    private function createAuthorConcentrationVote(User $author, User $voter, int $value = 1): array
    {
        $questions = [];

        for ($i = 0; $i <= VoteService::RING_LIMIT; $i++) {
            $questions[] = $this->createQuestion($author);
        }

        foreach ($questions as $question) {
            VoteService::cast($voter, $question, $value);
        }

        $vote = Vote::where('votable_type', Question::class)
            ->where('votable_id', $questions[VoteService::RING_LIMIT]->id)
            ->firstOrFail();

        return [$questions[VoteService::RING_LIMIT], $vote];
    }
}
