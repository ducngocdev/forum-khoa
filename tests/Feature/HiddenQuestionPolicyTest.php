<?php

namespace Tests\Feature;

use App\Models\{Answer, Comment, Question, Report, Subject, User, Vote};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HiddenQuestionPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_answers_and_comments_under_hidden_questions_cannot_be_interacted_with(): void
    {
        $author = User::factory()->create();
        $questionAuthor = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = Question::create([
            'user_id' => $questionAuthor->id,
            'subject_id' => Subject::create(['code' => 'HID101', 'name' => 'Hidden policy'])->id,
            'title' => 'A question that will become hidden',
            'body' => 'Question body with enough detail for a policy regression test.',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $author->id,
            'body' => 'An answer with enough detail for policy regression coverage.',
        ]);
        $comment = Comment::create([
            'commentable_type' => Answer::class,
            'commentable_id' => $answer->id,
            'user_id' => $questionAuthor->id,
            'body' => 'A visible comment on the answer.',
        ]);
        $question->update(['is_hidden' => true]);
        $this->actingAs($moderator);

        $this->postJson(route('votes.store'), [
            'type' => 'answer',
            'id' => $answer->id,
            'value' => 1,
        ])->assertUnprocessable();
        $this->post(route('comments.store'), [
            'type' => 'answer',
            'id' => $answer->id,
            'body' => 'A new comment under hidden content.',
        ])->assertNotFound();
        $this->post(route('reports.store'), [
            'type' => 'answer',
            'id' => $answer->id,
            'reason' => 'Hidden parent content',
        ])->assertNotFound();
        $this->post(route('bookmarks.answers.store', $answer))->assertNotFound();
        $this->put(route('answers.update', $answer), [
            'body' => 'Updated answer body with enough length.',
        ])->assertNotFound();
        $this->actingAs($questionAuthor)->post(route('answers.accept', $answer))->assertNotFound();
        $this->delete(route('comments.destroy', $comment))->assertNotFound();

        $this->assertSame(0, Vote::count());
        $this->assertSame(0, Report::count());
    }

    public function test_question_feed_counts_only_visible_answers(): void
    {
        $author = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A question with a withdrawn answer',
            'body' => 'Question body with enough detail for a visible answer count test.',
        ]);
        Answer::create([
            'question_id' => $question->id,
            'user_id' => User::factory()->create()->id,
            'body' => 'This answer was withdrawn and should not count in the feed.',
            'is_hidden' => true,
        ]);

        $this->get(route('questions.index'))
            ->assertOk()
            ->assertViewHas('questions', function ($questions) use ($question): bool {
                $listedQuestion = $questions->getCollection()->firstWhere('id', $question->id);

                return $listedQuestion !== null && $listedQuestion->answers_count === 0;
            });

        $this->get(route('questions.comments-panel', $question))
            ->assertOk()
            ->assertSee('Chưa có câu trả lời nào cho câu hỏi này.')
            ->assertDontSee('This answer was withdrawn');
    }

    public function test_moderating_a_question_clears_its_accepted_answer_and_reverses_awarded_reputation(): void
    {
        $questionAuthor = User::factory()->create();
        $answerAuthor = User::factory()->create();
        $reporter = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);
        $question = Question::create([
            'user_id' => $questionAuthor->id,
            'subject_id' => Subject::create(['code' => 'HID102', 'name' => 'Accepted answer'])->id,
            'title' => 'A reported question with an accepted answer',
            'body' => 'Question body with enough detail to test moderation effects.',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerAuthor->id,
            'body' => 'An accepted answer with enough detail for the test.',
        ]);
        $question->update(['accepted_answer_id' => $answer->id]);
        $answerAuthor->update(['reputation' => 10]);
        $questionAuthor->update(['reputation' => 0]);
        $report = Report::create([
            'reporter_id' => $reporter->id,
            'reportable_type' => Question::class,
            'reportable_id' => $question->id,
            'reason' => 'Question violates the rules',
            'status' => 'pending',
        ]);

        $this->actingAs($moderator)
            ->post(route('moderation.hide', $report), [
                'moderation_reason' => 'Nội dung vi phạm quy định.',
            ])
            ->assertRedirect();

        $this->assertNull($question->fresh()->accepted_answer_id);
        $this->assertSame(0, $answerAuthor->fresh()->reputation);
        $this->assertSame(-20, $questionAuthor->fresh()->reputation);
    }
}
