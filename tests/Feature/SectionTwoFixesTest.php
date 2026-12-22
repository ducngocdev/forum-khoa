<?php

namespace Tests\Feature;

use App\Models\{Answer, Question, Tag, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionTwoFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_question_is_hidden_from_profile_and_accept_notification_for_students(): void
    {
        $author = User::factory()->create(['name' => 'Tác Giả Ẩn Danh']);
        $studentAnswerer = User::factory()->create(['name' => 'Sinh Viên Trả Lời', 'role' => 'student']);
        $teacher = User::factory()->create(['name' => 'Giảng Viên Xem', 'role' => 'teacher']);

        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Câu hỏi ẩn danh cần bảo mật danh tính tuyệt đối',
            'body' => 'Nội dung câu hỏi ẩn danh đủ hai mươi ký tự hợp lệ.',
            'is_anonymous' => true,
        ]);

        // Another student viewing author's profile must NOT see the anonymous question
        $this->actingAs($studentAnswerer)
            ->get(route('users.show', $author))
            ->assertOk()
            ->assertDontSee($question->title);

        // Author and teacher CAN see it on the profile
        $this->actingAs($author)
            ->get(route('users.show', $author))
            ->assertOk()
            ->assertSee($question->title);

        $this->actingAs($teacher)
            ->get(route('users.show', $author))
            ->assertOk()
            ->assertSee($question->title);

        // Accepting a student's answer on an anonymous question must NOT leak the author's real name
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $studentAnswerer->id,
            'body' => 'Câu trả lời của sinh viên đủ mười ký tự.',
        ]);

        $this->actingAs($author)->post(route('answers.accept', $answer))->assertRedirect();

        $notification = $studentAnswerer->notifications()->latest()->firstOrFail();
        $this->assertSame('Sinh viên ẩn danh', $notification->data['user_name']);
        $this->assertNull($notification->data['user_id']);
        $this->assertStringNotContainsString('Tác Giả Ẩn Danh', $notification->data['message']);
    }

    public function test_special_character_tags_create_distinct_slugs_and_ignore_invalid_symbols(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('questions.store'), [
            'title' => 'So sánh C++ và C# trong lập trình hệ thống',
            'body' => 'Nội dung câu hỏi đủ hai mươi ký tự để kiểm tra gắn thẻ.',
            'tags' => 'C++, C#, ???, ---',
        ])->assertRedirect();

        $question = Question::where('user_id', $user->id)->latest()->firstOrFail();

        $this->assertSame(['cpp', 'csharp'], $question->tags()->orderBy('slug')->pluck('slug')->all());
        $this->assertDatabaseMissing('tags', ['slug' => '']);
        $this->assertSame(2, Tag::count());
    }

    public function test_admin_user_list_displays_vietnamese_teacher_role_label(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['name' => 'Thầy Hùng', 'role' => 'teacher']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Thầy Hùng')
            ->assertSee('Giảng viên');
    }

    public function test_question_view_count_increments_once_per_account_and_excludes_guests_and_author(): void
    {
        $author = User::factory()->create();
        $viewer = User::factory()->create();
        $secondViewer = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Bài viết kiểm tra chống tăng view ảo khi F5',
            'body' => 'Nội dung bài viết đủ hai mươi ký tự hợp lệ.',
        ]);

        $this->get(route('questions.show', $question))->assertOk();
        $this->assertSame(0, $question->fresh()->view_count);

        $this->actingAs($author)->get(route('questions.show', $question))->assertOk();
        $this->assertSame(0, $question->fresh()->view_count);

        $this->actingAs($viewer)->get(route('questions.show', $question))->assertOk();
        $this->actingAs($viewer)->get(route('questions.show', $question))->assertOk();
        $this->actingAs($viewer)->get(route('questions.show', $question))->assertOk();
        $this->assertSame(1, $question->fresh()->view_count);
        $this->assertDatabaseHas('question_views', [
            'question_id' => $question->id,
            'user_id' => $viewer->id,
        ]);

        $this->actingAs($secondViewer)->get(route('questions.show', $question))->assertOk();
        $this->assertSame(2, $question->fresh()->view_count);
        $this->assertDatabaseCount('question_views', 2);
    }

    public function test_demo_questions_start_without_synthetic_view_counts(): void
    {
        $this->seed(DatabaseSeeder::class);

        $question = Question::where('title', 'Khi nào nên dùng Eloquent relationship?')->firstOrFail();

        $this->assertSame(0, $question->view_count);
    }

    public function test_moderator_can_withdraw_question_and_withdrawing_clears_accepted_reputation(): void
    {
        $asker = User::factory()->create();
        $answerer = User::factory()->create();
        $moderator = User::factory()->create(['role' => 'moderator']);

        $question = Question::create([
            'user_id' => $asker->id,
            'title' => 'Câu hỏi có đáp án chuẩn trước khi bị thu hồi',
            'body' => 'Nội dung câu hỏi đủ hai mươi ký tự hợp lệ.',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $answerer->id,
            'body' => 'Câu trả lời hợp lệ đủ mười ký tự.',
        ]);

        $this->actingAs($asker)->post(route('answers.accept', $answer))->assertRedirect();
        $this->assertSame(10, $answerer->fresh()->reputation);
        $this->assertSame(0, $asker->fresh()->reputation);

        $this->actingAs($moderator)->delete(route('questions.destroy', $question))->assertRedirect();

        $this->assertTrue($question->fresh()->is_hidden);
        $this->assertNull($question->fresh()->accepted_answer_id);
        $this->assertSame(0, $answerer->fresh()->reputation);
        $this->assertSame(0, $asker->fresh()->reputation);
    }
}
