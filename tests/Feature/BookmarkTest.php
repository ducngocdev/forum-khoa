<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_can_save_and_remove_a_question_from_their_profile(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $question = $this->createQuestion($author, 'A saved question for later');

        $this->actingAs($reader)->post(route('bookmarks.questions.store', $question))
            ->assertRedirect();
        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $reader->id,
            'question_id' => $question->id,
            'answer_id' => null,
        ]);

        $this->get(route('users.show', $reader))
            ->assertOk()
            ->assertSee('Bài đăng và câu trả lời đã lưu')
            ->assertSee($question->title);
        $this->get(route('users.show', $author))
            ->assertOk()
            ->assertDontSee('Bài đăng và câu trả lời đã lưu');

        $this->delete(route('bookmarks.questions.destroy', $question))->assertRedirect();
        $this->assertDatabaseMissing('bookmarks', ['user_id' => $reader->id, 'question_id' => $question->id]);
    }

    public function test_ajax_bookmark_requests_return_the_updated_saved_state(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $question = $this->createQuestion($author, 'A question saved without reloading');

        $this->actingAs($reader)
            ->postJson(route('bookmarks.questions.store', $question))
            ->assertOk()
            ->assertExactJson(['saved' => true, 'message' => 'Đã lưu bài đăng.']);

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $reader->id,
            'question_id' => $question->id,
        ]);

        $this->deleteJson(route('bookmarks.questions.destroy', $question))
            ->assertOk()
            ->assertExactJson(['saved' => false, 'message' => 'Đã bỏ lưu bài đăng.']);

        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $reader->id,
            'question_id' => $question->id,
        ]);
    }

    public function test_a_user_can_save_and_remove_an_answer_from_their_profile(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $question = $this->createQuestion($author, 'A question with a useful answer');
        $answer = $question->answers()->create([
            'user_id' => $author->id,
            'body' => 'A detailed answer worth saving to read again.',
        ]);

        $this->actingAs($reader)->post(route('bookmarks.answers.store', $answer))
            ->assertRedirect();
        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $reader->id,
            'question_id' => null,
            'answer_id' => $answer->id,
        ]);

        $this->get(route('users.show', $reader))
            ->assertOk()
            ->assertSee($question->title)
            ->assertSee($answer->body)
            ->assertSee('#answer-' . $answer->id, false);

        $this->delete(route('bookmarks.answers.destroy', $answer))->assertRedirect();
        $this->assertDatabaseMissing('bookmarks', ['user_id' => $reader->id, 'answer_id' => $answer->id]);
    }

    public function test_guests_cannot_save_content_and_deleted_content_cascades_its_bookmarks(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $question = $this->createQuestion($author, 'A question to bookmark safely');
        $answer = $question->answers()->create([
            'user_id' => $author->id,
            'body' => 'A helpful answer for a saved item.',
        ]);

        $this->post(route('bookmarks.questions.store', $question))->assertRedirect(route('login'));
        $this->actingAs($reader)->post(route('bookmarks.answers.store', $answer))->assertRedirect();
        $this->assertSame(1, Bookmark::count());

        $question->delete();

        $this->assertDatabaseCount('bookmarks', 0);
    }

    public function test_saved_buttons_show_on_questions_and_answers(): void
    {
        $author = User::factory()->create();
        $reader = User::factory()->create();
        $question = $this->createQuestion($author, 'Bookmark actions appear here');
        $answer = $question->answers()->create([
            'user_id' => $author->id,
            'body' => 'A sufficiently helpful answer body.',
        ]);

        $this->actingAs($reader)->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Lưu bài đăng')
            ->assertSee('Lưu câu trả lời');

        $this->post(route('bookmarks.questions.store', $question));
        $this->post(route('bookmarks.answers.store', $answer));
        $this->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Đã lưu bài đăng · Bỏ lưu')
            ->assertSee('Đã lưu câu trả lời · Bỏ lưu');
    }

    private function createQuestion(User $user, string $title): Question
    {
        return Question::create([
            'user_id' => $user->id,
            'title' => $title,
            'body' => 'A question body with enough detail for a saved post.',
        ]);
    }
}
