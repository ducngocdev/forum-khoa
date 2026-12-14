<?php

namespace Tests\Feature;

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TeacherAndQuestionEnhancementTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_role_and_verified_answer(): void
    {
        $teacher = User::factory()->create([
            'name' => 'ThS. Nguyễn Văn A',
            'role' => 'teacher',
        ]);
        $student = User::factory()->create();

        $this->assertTrue($teacher->isTeacher());
        $this->assertTrue($teacher->canPinPost());

        $question = Question::create([
            'user_id' => $student->id,
            'title' => 'Làm sao giải quyết vấn đề deadlock trong hệ quản trị CSDL?',
            'body' => 'Nội dung câu hỏi học tập dài hơn 20 ký tự hợp lệ.',
            'post_type' => 'question',
        ]);

        $answer = Answer::create([
            'question_id' => $question->id,
            'user_id' => $teacher->id,
            'body' => 'Bạn cần sắp xếp thứ tự truy cập tài nguyên theo một trật tự toàn cục cố định.',
        ]);

        $response = $this->get(route('questions.show', $question));
        $response->assertOk();
        $response->assertSee('Giải đáp từ Giảng viên');
        $response->assertSee('user-role-badge--educator');
        $response->assertSee('ThS. Nguyễn Văn A');
    }

    public function test_moderator_or_teacher_can_pin_and_unpin_question(): void
    {
        $student = User::factory()->create();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherStudent = User::factory()->create(['role' => 'student']);

        $question = Question::create([
            'user_id' => $student->id,
            'title' => 'Thông báo quan trọng về lịch nộp đồ án niên luận',
            'body' => 'Nội dung thông báo hướng dẫn sinh viên dài hơn 20 ký tự.',
            'post_type' => 'question',
            'is_pinned' => false,
        ]);

        // Student cannot pin
        $forbiddenResponse = $this->actingAs($otherStudent)->post(route('questions.pin', $question));
        $forbiddenResponse->assertForbidden();

        // Teacher can pin
        $pinResponse = $this->actingAs($teacher)->post(route('questions.pin', $question));
        $pinResponse->assertRedirect();
        $this->assertTrue($question->fresh()->is_pinned);

        // Teacher can unpin
        $unpinResponse = $this->actingAs($teacher)->post(route('questions.pin', $question));
        $unpinResponse->assertRedirect();
        $this->assertFalse($question->fresh()->is_pinned);
    }

    public function test_student_cannot_gain_teacher_permissions_by_editing_academic_title(): void
    {
        $author = User::factory()->create(['name' => 'Nguyễn Văn Ẩn']);
        $student = User::factory()->create([
            'role' => 'student',
            'academic_title' => 'Giảng viên',
        ]);
        $question = Question::create([
            'user_id' => $author->id,
            'title' => 'Câu hỏi ẩn danh cần bảo vệ thông tin người hỏi',
            'body' => 'Nội dung chi tiết hợp lệ cho bài viết ẩn danh này.',
            'is_anonymous' => true,
        ]);
        Answer::create([
            'question_id' => $question->id,
            'user_id' => $student->id,
            'body' => 'Câu trả lời từ tài khoản sinh viên tự khai chức danh.',
        ]);

        $this->assertFalse($student->isTeacher());
        $this->assertFalse($student->canPinPost());

        $this->actingAs($student)
            ->post(route('questions.pin', $question))
            ->assertForbidden();

        $this->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Sinh viên ẩn danh')
            ->assertDontSee('Nguyễn Văn Ẩn')
            ->assertDontSee('Giải đáp từ Giảng viên');
    }

    public function test_pinned_questions_appear_at_the_top_of_index(): void
    {
        $user = User::factory()->create();

        $normalQuestion = Question::create([
            'user_id' => $user->id,
            'title' => 'Câu hỏi bình thường mới tạo hơn mười ký tự',
            'body' => 'Nội dung câu hỏi bình thường dài hơn 20 ký tự hợp lệ.',
            'post_type' => 'question',
            'is_pinned' => false,
            'created_at' => now(),
        ]);

        $pinnedQuestion = Question::create([
            'user_id' => $user->id,
            'title' => 'Thông báo đã ghim bài viết hơn mười ký tự',
            'body' => 'Nội dung thông báo ghim dài hơn 20 ký tự hợp lệ.',
            'post_type' => 'question',
            'is_pinned' => true,
            'created_at' => now()->subDays(5),
        ]);

        $response = $this->get(route('questions.index'));
        $response->assertOk();
        $response->assertSee('Đã ghim');

        // Check that pinned question appears before normal question in the response content
        $content = $response->getContent();
        $posPinned = strpos($content, 'Thông báo đã ghim bài viết');
        $posNormal = strpos($content, 'Câu hỏi bình thường mới tạo');
        $this->assertTrue($posPinned !== false && $posNormal !== false && $posPinned < $posNormal);
    }

    public function test_anonymous_questioning(): void
    {
        $author = User::factory()->create(['name' => 'Nguyễn Văn Ẩn']);
        $otherStudent = User::factory()->create(['name' => 'Trần Thị Bạn Học', 'role' => 'student']);
        $teacher = User::factory()->create(['name' => 'Thầy Giáo Viên', 'role' => 'teacher']);
        $bannedTeacher = User::factory()->create(['role' => 'teacher', 'is_banned' => true]);

        // Author creates an anonymous question
        $createResponse = $this->actingAs($author)->post(route('questions.store'), [
            'title' => 'Em muốn hỏi về con trỏ trong ngôn ngữ lập trình C++',
            'body' => 'Em chưa hiểu rõ về toán tử giải tham chiếu và cấp phát động.',
            'post_type' => 'question',
            'is_anonymous' => '1',
        ]);
        $createResponse->assertRedirect();

        $question = Question::where('user_id', $author->id)->latest()->first();
        $this->assertNotNull($question);
        $this->assertTrue($question->is_anonymous);

        // Other student viewing the question sees "Sinh viên ẩn danh"
        $guestOrStudentResponse = $this->actingAs($otherStudent)->get(route('questions.show', $question));
        $guestOrStudentResponse->assertOk();
        $guestOrStudentResponse->assertSee('Sinh viên ẩn danh');
        $guestOrStudentResponse->assertDontSee('Nguyễn Văn Ẩn');

        // Teacher viewing the question can see author's real identity
        $teacherResponse = $this->actingAs($teacher)->get(route('questions.show', $question));
        $teacherResponse->assertOk();
        $teacherResponse->assertSee('Nguyễn Văn Ẩn');
        $teacherResponse->assertSee('Đăng ẩn danh');

        $bannedTeacherResponse = $this->actingAs($bannedTeacher)->get(route('questions.show', $question));
        $bannedTeacherResponse->assertOk();
        $bannedTeacherResponse->assertDontSee('Nguyễn Văn Ẩn');
        $questionCard = Blade::render('<x-question-card :question="$question" />', compact('question'));
        $this->assertStringNotContainsString('Nguyễn Văn Ẩn', $questionCard);
        $this->get(route('users.show', $author))
            ->assertOk()
            ->assertDontSee('Em muốn hỏi về con trỏ trong ngôn ngữ lập trình C++');

        // Author themselves can see their identity with "Đăng ẩn danh"
        $authorResponse = $this->actingAs($author)->get(route('questions.show', $question));
        $authorResponse->assertOk();
        $authorResponse->assertSee('Nguyễn Văn Ẩn');
        $authorResponse->assertSee('Đăng ẩn danh');
    }
}
