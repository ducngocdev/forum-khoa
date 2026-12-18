<?php

namespace Tests\Feature;

use App\Models\{Answer, Question, Subject, Tag, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostEditTest extends TestCase
{
    use RefreshDatabase;

    public function test_author_can_view_edit_question_page(): void
    {
        $user = User::factory()->create();
        $subject = Subject::create(['code' => 'IN4012N', 'name' => 'Lập trình căn bản']);
        $question = Question::create([
            'user_id' => $user->id,
            'subject_id' => $subject->id,
            'title' => 'Làm sao để giải phương trình bậc hai trong C++?',
            'body' => 'Em đang gặp khó khăn khi xử lý trường hợp delta âm, xin mọi người giúp đỡ.',
            'post_type' => 'question',
        ]);

        $response = $this->actingAs($user)->get(route('questions.edit', $question));

        $response->assertOk();
        $response->assertSee('Chỉnh sửa bài viết');
        $response->assertSee('Làm sao để giải phương trình bậc hai trong C++?');
        $response->assertSee('IN4012N · Lập trình căn bản');
        $response->assertDontSee('name="is_anonymous"', false);
    }

    public function test_author_can_update_their_question(): void
    {
        $user = User::factory()->create();
        $subject1 = Subject::create(['code' => 'IN4012N', 'name' => 'Lập trình căn bản']);
        $subject2 = Subject::create(['code' => 'IN4107', 'name' => 'Cơ sở dữ liệu']);
        $question = Question::create([
            'user_id' => $user->id,
            'subject_id' => $subject1->id,
            'title' => 'Tiêu đề cũ dài hơn mười ký tự',
            'body' => 'Nội dung cũ của câu hỏi này dài hơn hai mươi ký tự để hợp lệ.',
            'post_type' => 'question',
        ]);

        $response = $this->actingAs($user)->put(route('questions.update', $question), [
            'title' => 'Tiêu đề mới đã được cập nhật chuẩn xác',
            'body' => 'Nội dung mới chi tiết hơn rất nhiều, có bối cảnh bài tập rõ ràng hơn.',
            'subject_id' => $subject2->id,
            'post_type' => 'question',
            'tags' => 'cpp, thuat-toan',
            'is_anonymous' => '1',
        ]);

        $response->assertRedirect(route('questions.show', $question));
        $response->assertSessionHas('status', 'Đã cập nhật bài viết thành công.');

        $question->refresh();
        $this->assertSame('Tiêu đề mới đã được cập nhật chuẩn xác', $question->title);
        $this->assertSame('Nội dung mới chi tiết hơn rất nhiều, có bối cảnh bài tập rõ ràng hơn.', $question->body);
        $this->assertSame($subject2->id, $question->subject_id);
        $this->assertFalse($question->is_anonymous);
        $this->assertTrue($question->tags()->where('name', 'cpp')->exists());
    }

    public function test_editing_a_legacy_anonymous_question_keeps_its_author_hidden(): void
    {
        $author = User::factory()->create(['name' => 'Nguyễn Văn Ẩn']);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'A legacy anonymous question with a private author',
            'body' => 'Its anonymity must remain after future edits.',
            'is_anonymous' => true,
        ]);

        $this->actingAs($author)
            ->get(route('questions.edit', $question))
            ->assertOk()
            ->assertDontSee('name="is_anonymous"', false);

        $this->actingAs($author)->put(route('questions.update', $question), [
            'title' => 'An edited legacy anonymous question',
            'body' => 'Editing the content must not change its privacy.',
            'is_anonymous' => '0',
        ])->assertRedirect(route('questions.show', $question));

        $this->assertTrue($question->fresh()->is_anonymous);
        $this->actingAs(User::factory()->create())
            ->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Sinh viên ẩn danh')
            ->assertDontSee('Nguyễn Văn Ẩn');
    }

    public function test_non_author_cannot_edit_or_update_question(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Câu hỏi của tác giả ban đầu',
            'body' => 'Nội dung bài viết ban đầu dài hơn hai mươi ký tự.',
            'post_type' => 'question',
        ]);

        $this->actingAs($otherUser)
            ->get(route('questions.edit', $question))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->put(route('questions.update', $question), [
                'title' => 'Người lạ cố tình sửa tiêu đề',
                'body' => 'Người lạ cố tình sửa nội dung của người khác.',
            ])
            ->assertForbidden();
    }

    public function test_author_can_update_their_answer(): void
    {
        $author = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Câu hỏi mẫu cho phần trả lời',
            'body' => 'Nội dung câu hỏi mẫu đủ dài hơn hai mươi ký tự.',
            'post_type' => 'question',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $author->id,
            'body' => 'Câu trả lời ban đầu chưa đầy đủ chi tiết.',
        ]);

        $response = $this->actingAs($author)->put(route('answers.update', $answer), [
            'body' => 'Câu trả lời đã được bổ sung giải thuật chi tiết và code mẫu.',
        ]);

        $response->assertRedirect();
        $answer->refresh();
        $this->assertSame('Câu trả lời đã được bổ sung giải thuật chi tiết và code mẫu.', $answer->body);
    }

    public function test_non_author_cannot_update_answer(): void
    {
        $author = User::factory()->create();
        $otherUser = User::factory()->create();
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Câu hỏi mẫu cho phần trả lời',
            'body' => 'Nội dung câu hỏi mẫu đủ dài hơn hai mươi ký tự.',
            'post_type' => 'question',
        ]);
        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $author->id,
            'body' => 'Câu trả lời ban đầu của tác giả.',
        ]);

        $this->actingAs($otherUser)
            ->put(route('answers.update', $answer), [
                'body' => 'Người khác cố tình thay đổi đáp án.',
            ])
            ->assertForbidden();
    }

    public function test_moderator_can_update_any_question(): void
    {
        $author = User::factory()->create();
        $mod = User::factory()->create(['role' => 'moderator']);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Bài viết cần kiểm duyệt chỉnh sửa',
            'body' => 'Nội dung bài viết cần mod chỉnh sửa định dạng lại.',
            'post_type' => 'question',
        ]);

        $response = $this->actingAs($mod)->put(route('questions.update', $question), [
            'title' => 'Tiêu đề đã được kiểm duyệt viên chuẩn hoá',
            'body' => 'Nội dung đã được kiểm duyệt viên định dạng lại rõ ràng hơn.',
        ]);

        $response->assertRedirect(route('questions.show', $question));
        $question->refresh();
        $this->assertSame('Tiêu đề đã được kiểm duyệt viên chuẩn hoá', $question->title);
    }
}
