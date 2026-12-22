<?php

namespace Tests\Feature;

use App\Models\{Answer, Question, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeedbackFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_similar_questions_returns_relevant_matches_and_excludes_unrelated_posts(): void
    {
        $user = User::factory()->create();

        $joinQuestion = Question::create([
            'user_id' => $user->id,
            'title' => 'Khác nhau giữa INNER JOIN và LEFT JOIN là gì?',
            'body' => 'Em chưa hiểu rõ khi nào dùng INNER JOIN và khi nào dùng LEFT JOIN trong SQL.',
        ]);
        Question::create([
            'user_id' => $user->id,
            'title' => 'Cách cài đặt PHP trên Windows?',
            'body' => 'Em cần cài môi trường PHP để thực hành lập trình trên Windows.',
        ]);
        Question::create([
            'user_id' => $user->id,
            'title' => 'Phân biệt interface và abstract class trong Java',
            'body' => 'Trong bài tập Java, trường hợp nào nên chọn interface thay vì abstract class?',
        ]);
        Question::create([
            'user_id' => $user->id,
            'title' => 'INNER JOIN ẩn không được gợi ý',
            'body' => 'Nội dung bài viết này đang bị ẩn.',
            'is_hidden' => true,
        ]);

        // Relevant match (including unaccented query)
        $this->actingAs($user)
            ->getJson(route('questions.similar', ['title' => 'Cach dung INNER JOIN va LEFT JOIN']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonFragment(['title' => $joinQuestion->title]);

        // Unrelated framing-only overlap ("Cài đặt" vs "Cách cài đặt PHP") must not match
        $this->actingAs($user)
            ->getJson(route('questions.similar', ['title' => 'Cách cài đặt Docker trên Ubuntu']))
            ->assertOk()
            ->assertExactJson([]);

        // Completely unrelated query must return empty array
        $this->actingAs($user)
            ->getJson(route('questions.similar', ['title' => 'Học lập trình Rust từ đầu']))
            ->assertOk()
            ->assertExactJson([]);

        // Generic stopwords only must return empty array
        $this->actingAs($user)
            ->getJson(route('questions.similar', ['title' => 'Làm thế nào để']))
            ->assertOk()
            ->assertExactJson([]);
    }

    public function test_seeded_admin_and_moderator_reputations_match_logs_and_accepted_answers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::where('email', 'admin@forum.test')->firstOrFail();
        $moderator = User::where('email', 'mod@forum.test')->firstOrFail();

        $this->assertSame((int) $admin->reputationLogs()->sum('points'), $admin->reputation);
        $this->assertSame((int) $moderator->reputationLogs()->sum('points'), $moderator->reputation);
        $this->assertGreaterThan(0, $admin->reputation);
        $this->assertGreaterThan(0, $moderator->reputation);

        $adminAccepted = Answer::where('user_id', $admin->id)
            ->whereHas('question', fn ($q) => $q->whereColumn('questions.accepted_answer_id', 'answers.id'))
            ->count();
        $modAccepted = Answer::where('user_id', $moderator->id)
            ->whereHas('question', fn ($q) => $q->whereColumn('questions.accepted_answer_id', 'answers.id'))
            ->count();

        $this->assertGreaterThan(0, $adminAccepted);
        $this->assertGreaterThan(0, $modAccepted);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('12')
            ->assertSee('Tổng tài khoản')
            ->assertSee('Đang hoạt động');
    }

    public function test_server_side_validation_enforces_rules_and_returns_vietnamese_errors(): void
    {
        $user = User::factory()->create();
        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'Câu hỏi hợp lệ để kiểm tra trả lời',
            'body' => 'Nội dung câu hỏi đủ 20 ký tự để kiểm tra xác thực.',
        ]);

        $this->actingAs($user)
            ->get(route('questions.create'))
            ->assertOk()
            ->assertSee('novalidate', false);

        // Empty / whitespace-only inputs must fail server-side validation
        $this->actingAs($user)
            ->from(route('questions.create'))
            ->post(route('questions.store'), [
                'title' => '   ',
                'body' => 'short',
            ])
            ->assertRedirect(route('questions.create'))
            ->assertSessionHasErrors(['title', 'body']);

        // Follow redirect to verify Vietnamese server-side messages are rendered
        $response = $this->actingAs($user)
            ->followingRedirects()
            ->from(route('questions.create'))
            ->post(route('questions.store'), [
                'title' => 'Ngắn',
                'body' => 'Quá ngắn',
            ]);

        $response->assertOk()
            ->assertSee('Tiêu đề bài viết phải có ít nhất 10 ký tự.')
            ->assertSee('Nội dung chi tiết phải có ít nhất 20 ký tự.');

        // Answer validation
        $this->actingAs($user)
            ->from(route('questions.show', $question))
            ->post(route('answers.store', $question), [
                'body' => 'Ngắn',
            ])
            ->assertRedirect(route('questions.show', $question))
            ->assertSessionHasErrors(['body']);
    }
}
