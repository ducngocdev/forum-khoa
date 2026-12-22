<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnswerActionInterfaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_owner_sees_a_clear_accept_answer_action(): void
    {
        [$asker, $question] = $this->createQuestionWithAnswer();

        $this->actingAs($asker)
            ->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Chọn đáp án đúng')
            ->assertSee('Đánh dấu câu trả lời này là đáp án đúng cho câu hỏi của bạn.');
    }

    public function test_answer_author_does_not_see_the_accept_answer_action(): void
    {
        [$asker, $question, $answerAuthor] = $this->createQuestionWithAnswer();

        $this->actingAs($answerAuthor)
            ->get(route('questions.show', $question))
            ->assertOk()
            ->assertDontSee('Chọn đáp án đúng');
    }

    private function createQuestionWithAnswer(): array
    {
        $asker = User::factory()->create();
        $answerAuthor = User::factory()->create();
        $subject = Subject::create([
            'code' => fake()->unique()->bothify('??###'),
            'name' => fake()->word(),
        ]);
        $question = Question::create([
            'user_id' => $asker->id,
            'subject_id' => $subject->id,
            'title' => 'A question title',
            'body' => 'A question body with enough detail.',
        ]);
        Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerAuthor->id,
            'body' => 'An answer with enough detail.',
        ]);

        return [$asker, $question, $answerAuthor];
    }
}
