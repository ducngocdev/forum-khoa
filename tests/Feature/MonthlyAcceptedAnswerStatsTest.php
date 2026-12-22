<?php

namespace Tests\Feature;

use App\Models\{Answer, Question, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonthlyAcceptedAnswerStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_ranking_uses_acceptance_time_not_question_edit_time(): void
    {
        $answerer = User::factory()->create();
        $author = User::factory()->create();

        $this->createAcceptedAnswer(
            $author,
            $answerer,
            acceptedAt: now()->subMonth()->startOfMonth()->addDays(3),
            updatedAt: now()
        );
        $this->createAcceptedAnswer(
            $author,
            $answerer,
            acceptedAt: now()->startOfMonth()->addDay(),
            updatedAt: now()
        );

        $response = $this->get(route('stats'))->assertOk();
        $monthlyRank = collect($response->viewData('topMonth'))->firstWhere('id', $answerer->id);

        $this->assertSame(1, $monthlyRank->accepted_month);
    }

    private function createAcceptedAnswer(User $author, User $answerer, $acceptedAt, $updatedAt): void
    {
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A question used for monthly acceptance statistics',
            'body' => 'Question content with enough detail for a feature test.',
            'accepted_at' => $acceptedAt,
            'created_at' => $acceptedAt,
            'updated_at' => $updatedAt,
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerer->id,
            'body' => 'An answer accepted for a monthly statistics test.',
        ]);
        $question->update(['accepted_answer_id' => $answer->id]);
    }
}
