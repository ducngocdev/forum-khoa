<?php

namespace Tests\Feature;

use App\Models\{Question, QuestionMedia, Subject, Tag, User};
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class QuestionComposerTest extends TestCase
{
    use RefreshDatabase;

    public function test_question_can_be_posted_without_a_subject_and_with_an_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $image = UploadedFile::fake()->createWithContent(
            'diagram.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/lS8AAAAASUVORK5CYII=')
        );

        $response = $this->actingAs($user)->post(route('questions.store'), [
            'title' => 'How does this query work?',
            'body' => 'I have included a diagram to explain the question.',
            'attachments' => [$image],
        ]);

        $question = Question::where('title', 'How does this query work?')->firstOrFail();
        $response->assertRedirect(route('questions.show', $question));
        $this->assertNull($question->subject_id);
        $this->assertSame('question', $question->post_type);

        $media = $question->media()->firstOrFail();
        $this->assertSame('image/png', $media->mime_type);
        $this->assertSame('diagram.png', $media->original_name);
        Storage::disk('public')->assertExists($media->path);
        $this->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Ảnh đính kèm của câu hỏi')
            ->assertSee('data-image-viewer', false)
            ->assertSee('data-history-back', false)
            ->assertDontSee('target="_blank"', false);
        $this->get(route('questions.index'))
            ->assertOk()
            ->assertSee($question->title)
            ->assertSee('question-feed-card__media', false);
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($question->title)
            ->assertSee('question-feed-card__media', false);
    }

    public function test_question_title_and_body_can_exceed_previous_storage_limits(): void
    {
        $user = User::factory()->create();
        $title = str_repeat('T', 300);
        $body = str_repeat('B', 70_000);

        $this->actingAs($user)->post(route('questions.store'), [
            'title' => $title,
            'body' => $body,
        ])->assertRedirect();

        $question = Question::where('title', $title)->firstOrFail();
        $this->assertSame(70_000, strlen($question->body));

        $updatedTitle = str_repeat('U', 300);
        $updatedBody = str_repeat('C', 70_001);

        $this->put(route('questions.update', $question), [
            'title' => $updatedTitle,
            'body' => $updatedBody,
        ])->assertRedirect();

        $question->refresh();
        $this->assertSame($updatedTitle, $question->title);
        $this->assertSame(70_001, strlen($question->body));
    }

    public function test_question_can_be_posted_with_a_video_attachment(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $video = UploadedFile::fake()->create('walkthrough.mp4', 512, 'video/mp4');

        $this->actingAs($user)->post(route('questions.store'), [
            'title' => 'How do I reproduce this issue?',
            'body' => 'This short recording shows the issue I am seeing.',
            'attachments' => [$video],
        ])->assertRedirect();

        $media = QuestionMedia::firstOrFail();
        $this->assertSame('video/mp4', $media->mime_type);
        $this->assertTrue($media->is_video);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_question_upload_count_is_limited_to_six_files(): void
    {
        $user = User::factory()->create();
        $attachments = [];
        for ($i = 1; $i <= 7; $i++) {
            $attachments[] = UploadedFile::fake()->create("notes-{$i}.txt", 1, 'text/plain');
        }

        $this->actingAs($user)
            ->from(route('questions.create'))
            ->post(route('questions.store'), [
                'title' => 'Question with too many files',
                'body' => 'This question intentionally exceeds the attachment limit.',
                'attachments' => $attachments,
            ])
            ->assertRedirect(route('questions.create'))
            ->assertSessionHasErrors('attachments');

        $this->assertDatabaseCount('questions', 0);
    }

    public function test_rolling_back_an_attachment_removal_keeps_its_file(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'Question with a removable attachment',
            'body' => 'The question has a tag so the update can fail after selecting a file for removal.',
        ]);
        $tag = Tag::create(['name' => 'Rollback check', 'slug' => 'rollback-check']);
        $question->tags()->attach($tag);

        $path = "questions/{$question->id}/diagram.png";
        Storage::disk('public')->put($path, 'image');
        $media = $question->media()->create([
            'path' => $path,
            'mime_type' => 'image/png',
            'original_name' => 'diagram.png',
        ]);

        $this->withoutExceptionHandling();
        DB::listen(static function (QueryExecuted $query): void {
            $sql = strtolower(ltrim($query->sql));
            if (str_starts_with($sql, 'delete') && str_contains($sql, 'question_tag')) {
                throw new \RuntimeException('Simulated tag synchronization failure.');
            }
        });

        try {
            $this->actingAs($user)->put(route('questions.update', $question), [
                'title' => 'Updated question title',
                'body' => 'The updated body remains valid while the transaction is rolled back.',
                'remove_media_ids' => [$media->id],
            ]);
            $this->fail('The simulated database failure should be rethrown.');
        } catch (\Throwable $exception) {
            $this->assertStringContainsString('Simulated tag synchronization failure.', $exception->getMessage());
        }

        Storage::disk('public')->assertExists($path);
        $this->assertDatabaseHas('question_media', ['id' => $media->id]);
        $this->assertDatabaseHas('question_tag', [
            'question_id' => $question->id,
            'tag_id' => $tag->id,
        ]);
        $this->assertSame($question->title, $question->fresh()->title);
    }

    public function test_invalid_video_upload_error_renders_on_the_create_page(): void
    {
        $user = User::factory()->create();
        $invalidVideo = UploadedFile::fake()->create('walkthrough.mp4', 512, 'text/plain');

        $response = $this->actingAs($user)
            ->from(route('questions.create'))
            ->post(route('questions.store'), [
                'title' => 'How do I reproduce this issue?',
                'body' => 'This recording should be a valid video file.',
                'attachments' => [$invalidVideo],
            ]);

        $response->assertRedirect(route('questions.create'))
            ->assertSessionHasErrors('attachments.0');

        $this->get(route('questions.create'))
            ->assertOk()
            ->assertSee('Chưa thể đăng bài');
    }

    public function test_question_composer_has_cancel_action_optional_subject_and_attachment_controls(): void
    {
        Subject::create(['code' => 'CS101', 'name' => 'Computer Science']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('questions.create'))
            ->assertOk()
            ->assertSee('Hủy và quay lại')
            ->assertSee('không bắt buộc')
            ->assertSee('attachments[]')
            ->assertSee('name="post_type" value="question"', false)
            ->assertSee('name="post_type" value="share"', false)
            ->assertSee('Đăng bài')
            ->assertSee('id="question-title"', false)
            ->assertSee('id="question-body"', false)
            ->assertDontSee('name="is_anonymous"', false)
            ->assertDontSee('maxlength="200"', false)
            ->assertDontSee('minlength=', false)
            ->assertDontSee('data-writing-field', false);
    }

    public function test_new_questions_cannot_be_posted_anonymously(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('questions.store'), [
            'title' => 'A question posted with an obsolete anonymous field',
            'body' => 'The server must ignore attempts to post anonymously.',
            'is_anonymous' => '1',
        ])->assertRedirect();

        $question = Question::where('title', 'A question posted with an obsolete anonymous field')->firstOrFail();
        $this->assertFalse($question->is_anonymous);
    }

    public function test_question_can_be_posted_with_single_character_title_and_body(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('questions.store'), [
            'title' => 'T',
            'body' => 'B',
        ])->assertRedirect();

        $this->assertDatabaseHas('questions', ['title' => 'T', 'body' => 'B']);
    }

    public function test_share_posts_are_saved_and_use_comments_instead_of_answers(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('questions.store'), [
            'post_type' => 'share',
            'title' => 'My useful study notes',
            'body' => 'Here are some notes that may help other students.',
        ]);

        $question = Question::where('title', 'My useful study notes')->firstOrFail();
        $this->assertSame('share', $question->post_type);
        $response->assertRedirect(route('questions.show', $question));

        $this->actingAs($user)->get(route('questions.show', $question))
            ->assertOk()
            ->assertSee('Bài chia sẻ')
            ->assertSee('Tăng điểm bài viết')
            ->assertSee('Giảm điểm bài viết')
            ->assertDontSee('Đánh giá Yes')
            ->assertDontSee('Đánh giá No')
            ->assertSee('id="post-comments"', false)
            ->assertDontSee('id="answer-form"', false);

        $this->get(route('questions.index'))
            ->assertOk()
            ->assertSee('0 phiếu')
            ->assertDontSee('Đánh giá Yes')
            ->assertDontSee('Đánh giá No');
    }

    public function test_question_list_can_be_filtered_by_post_type(): void
    {
        $user = User::factory()->create();
        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'A question to filter by type',
            'body' => 'This is a question body long enough for the test.',
            'post_type' => 'question',
        ]);
        $share = Question::create([
            'user_id' => $user->id,
            'title' => 'A share post to filter by type',
            'body' => 'This is a shared post body long enough for the test.',
            'post_type' => 'share',
        ]);

        $this->get(route('questions.index', ['post_type' => 'share']))
            ->assertOk()
            ->assertSee($share->title)
            ->assertDontSee($question->title)
            ->assertSee('value="share"', false);

        $this->get(route('questions.index', ['post_type' => 'question']))
            ->assertOk()
            ->assertSee($question->title)
            ->assertDontSee($share->title)
            ->assertSee('value="question"', false);
    }

    public function test_question_attachments_are_deleted_when_the_author_is_deleted(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $subject = Subject::create(['code' => 'CS102', 'name' => 'Databases']);
        $question = Question::create([
            'user_id' => $user->id,
            'subject_id' => $subject->id,
            'title' => 'A question with an attachment',
            'body' => 'Some explanatory content for this question.',
        ]);
        Storage::disk('public')->put('questions/' . $question->id . '/image.png', 'image');
        $media = $question->media()->create([
            'path' => 'questions/' . $question->id . '/image.png',
            'mime_type' => 'image/png',
        ]);

        $user->delete();

        Storage::disk('public')->assertMissing($media->path);
        $this->assertDatabaseMissing('question_media', ['id' => $media->id]);
    }

    public function test_question_update_cannot_count_another_questions_media_as_removed(): void
    {
        $user = User::factory()->create();
        $question = Question::create([
            'user_id' => $user->id,
            'title' => 'A question already at its attachment limit',
            'body' => 'The body has enough text to pass the update validation rules.',
        ]);
        $otherQuestion = Question::create([
            'user_id' => $user->id,
            'title' => 'Another question with separate media',
            'body' => 'This is another body with enough text for validation.',
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $question->media()->create([
                'path' => "questions/{$question->id}/{$i}.png",
                'mime_type' => 'image/png',
            ]);
        }

        $foreignMedia = $otherQuestion->media()->create([
            'path' => "questions/{$otherQuestion->id}/foreign.png",
            'mime_type' => 'image/png',
        ]);

        $this->actingAs($user)
            ->put(route('questions.update', $question), [
                'title' => 'An updated question title',
                'body' => 'The updated body remains long enough for validation.',
                'remove_media_ids' => [$foreignMedia->id],
            ])
            ->assertSessionHasErrors('remove_media_ids.0');

        $this->assertSame(6, $question->media()->count());
        $this->assertDatabaseHas('question_media', ['id' => $foreignMedia->id]);
    }
}
