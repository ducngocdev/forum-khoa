<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Question;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubjectManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_administrators_can_manage_subjects(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->get(route('admin.subjects.index'))
            ->assertForbidden();

        $this->post(route('admin.subjects.store'), [
            'code' => 'CS101',
            'name' => 'Lập trình căn bản',
        ])->assertForbidden();

        $this->assertDatabaseMissing('subjects', ['code' => 'CS101']);
    }

    public function test_administrator_can_add_a_subject_and_duplicate_codes_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->get(route('admin.subjects.index'))
            ->assertOk()
            ->assertSee('Quản lý môn học phần');

        $this->post(route('admin.subjects.store'), [
            'code' => 'cs101',
            'name' => 'Lập trình căn bản',
        ])->assertRedirect(route('admin.subjects.index'))
            ->assertSessionHas('status', 'Đã thêm môn học.');

        $this->assertDatabaseHas('subjects', [
            'code' => 'CS101',
            'name' => 'Lập trình căn bản',
        ]);

        $this->post(route('admin.subjects.store'), [
            'code' => 'CS101',
            'name' => 'Môn trùng mã',
        ])->assertSessionHasErrors('code');

        $this->assertSame(1, Subject::count());
    }

    public function test_only_administrators_can_update_subjects(): void
    {
        $subject = Subject::create(['code' => 'CS101', 'name' => 'Lập trình căn bản']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->patch(route('admin.subjects.update', $subject), [
                'code' => 'CS111',
                'name' => 'Lập trình nâng cao',
            ])
            ->assertForbidden();

        $this->assertSame('CS101', $subject->refresh()->getAttribute('code'));
    }

    public function test_administrator_can_update_subject_and_duplicate_codes_are_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $subject = Subject::create(['code' => 'CS102', 'name' => 'Cơ sở dữ liệu']);
        Subject::create(['code' => 'CS103', 'name' => 'Hệ điều hành']);
        $this->actingAs($admin);

        $this->patch(route('admin.subjects.update', $subject), [
            'code' => 'cs102',
            'name' => 'Cơ sở dữ liệu nâng cao',
        ])->assertRedirect(route('admin.subjects.index'))
            ->assertSessionHas('status', 'Đã cập nhật môn học.');

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->getKey(),
            'code' => 'CS102',
            'name' => 'Cơ sở dữ liệu nâng cao',
        ]);

        $this->patch(route('admin.subjects.update', $subject), [
            'code' => 'CS103',
            'name' => 'Tên khác',
        ])->assertSessionHasErrors('code');
    }

    public function test_only_administrators_can_delete_subjects(): void
    {
        $subject = Subject::create(['code' => 'CS101', 'name' => 'Lập trình căn bản']);
        $student = User::factory()->create(['role' => 'student']);

        $this->actingAs($student)
            ->delete(route('admin.subjects.destroy', $subject))
            ->assertForbidden();

        $this->assertDatabaseHas('subjects', ['id' => $subject->getKey()]);
    }

    public function test_administrator_can_delete_subject_and_unlinks_existing_questions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $author = User::factory()->create();
        $subject = Subject::create(['code' => 'CS102', 'name' => 'Cơ sở dữ liệu']);
        $question = Question::create([
            'user_id' => $author->getKey(),
            'subject_id' => $subject->getKey(),
            'post_type' => 'question',
            'title' => 'Câu hỏi có môn học',
            'body' => 'Nội dung câu hỏi',
            'is_anonymous' => false,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.subjects.destroy', $subject))
            ->assertRedirect(route('admin.subjects.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('subjects', ['id' => $subject->getKey()]);
        $this->assertNull($question->refresh()->getAttribute('subject_id'));
    }
}
