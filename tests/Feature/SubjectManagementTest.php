<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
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
}
