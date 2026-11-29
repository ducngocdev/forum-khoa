<?php
namespace App\Http\Controllers;

use App\Models\{Question, Subject, Tag};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class QuestionController extends Controller
{
    private const FT = 'MATCH(title, body) AGAINST (? IN NATURAL LANGUAGE MODE)';

    public function index(Request $r)
    {
        $q = Question::with(['user', 'subject', 'tags', 'media'])->withCount([
            'answers',
            'comments',
            'votes as yes_votes_count' => fn ($votes) => $votes->where('value', 1),
            'votes as no_votes_count' => fn ($votes) => $votes->where('value', -1),
        ])->where('is_hidden', false);
        if ($r->user()) {
            $q->withExists(['bookmarks as is_saved' => fn ($bookmarks) => $bookmarks->where('user_id', $r->user()->id)]);
        }
        if ($r->filled('post_type') && in_array($r->post_type, ['question', 'share'], true)) {
            $q->where('post_type', $r->post_type);
        }
        if ($s = trim((string) $r->q)) {
            if ($q->getModel()->getConnection()->getDriverName() === 'mysql') {
                $q->orderByDesc('is_pinned')->whereRaw(self::FT, [$s])->orderByRaw(self::FT . ' DESC', [$s]);
            } else {
                $term = '%' . $s . '%';
                $q->orderByDesc('is_pinned')
                    ->where(fn ($query) => $query->where('title', 'like', $term)->orWhere('body', 'like', $term))
                    ->latest();
            }
        }
        else {
            $q->orderByDesc('is_pinned');
            match ($r->sort) {
                'votes' => $q->orderByDesc('score'),
                'views' => $q->orderByDesc('view_count'),
                default => $q->latest(),
            };
        }
        if ($r->subject) $q->where('subject_id', $r->subject);
        if ($r->tag) $q->whereHas('tags', fn ($t) => $t->where('slug', $r->tag));
        if ($r->filter === 'unanswered') $q->whereNull('accepted_answer_id');
        return view('questions.index', [
            'questions' => $q->paginate(10)->withQueryString(),
            'subjects' => Subject::orderBy('code')->get(),
            'groupedSubjects' => Subject::groupedByCategory(),
            'tags' => Tag::orderBy('name')->get(),
            'popularTags' => Tag::withCount('questions')->orderByDesc('questions_count')->limit(10)->get(),
            'topUsers' => \Illuminate\Support\Facades\DB::table('v_top_contributors')
                ->leftJoin('users as contributor', 'contributor.id', '=', 'v_top_contributors.id')
                ->select('v_top_contributors.*', 'contributor.avatar_path')
                ->orderByDesc('v_top_contributors.reputation')
                ->limit(5)
                ->get(),
        ]);
    }

    public function create()
    {
        return view('questions.create', [
            'subjects' => Subject::orderBy('code')->get(),
            'groupedSubjects' => Subject::groupedByCategory(),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'post_type' => 'sometimes|in:question,share',
            'title' => 'required|string|min:10|max:200', 'body' => 'required|string|min:20',
            'subject_id' => 'nullable|exists:subjects,id', 'tags' => 'nullable|string|max:200',
            'is_anonymous' => 'nullable|boolean',
            'attachments' => 'nullable|array|max:6',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,mov|max:51200',
        ]);

        $attachments = $r->file('attachments', []);
        foreach ($attachments as $file) {
            if (str_starts_with((string) $file->getMimeType(), 'image/') && $file->getSize() > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'attachments' => 'Mỗi ảnh được chọn không vượt quá 5 MB.',
                ]);
            }
        }

        $storedPaths = [];
        try {
            $question = DB::transaction(function () use ($r, $d, $attachments, &$storedPaths) {
                $question = Question::create([
                    'user_id' => $r->user()->id,
                    'subject_id' => !empty($d['subject_id']) ? $d['subject_id'] : null,
                    'post_type' => $d['post_type'] ?? 'question',
                    'title' => $d['title'],
                    'body' => $d['body'],
                    'is_anonymous' => $r->boolean('is_anonymous'),
                ]);
                $ids = collect(explode(',', $d['tags'] ?? ''))->map(fn ($t) => trim($t))->filter()->unique()->take(5)
                    ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
                $question->tags()->sync($ids);

                foreach ($attachments as $file) {
                    $path = $file->store('questions/' . $question->id, 'public');
                    if ($path === false) {
                        throw new RuntimeException('Không thể lưu tệp đính kèm.');
                    }
                    $storedPaths[] = $path;
                    $question->media()->create([
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                    ]);
                }

                return $question;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('questions.show', $question);
    }

    public function edit(Question $question)
    {
        abort_unless(auth()->id() === $question->user_id || auth()->user()->isModerator(), 403);
        abort_if($question->is_hidden, 404);

        $question->load(['tags', 'media']);
        $subjects = Subject::orderBy('code')->get();
        $groupedSubjects = Subject::groupedByCategory();
        $tags = $question->tags->pluck('name')->implode(', ');

        return view('questions.edit', compact('question', 'subjects', 'groupedSubjects', 'tags'));
    }

    public function update(Request $r, Question $question)
    {
        abort_unless(auth()->id() === $question->user_id || auth()->user()->isModerator(), 403);
        abort_if($question->is_hidden, 404);

        $d = $r->validate([
            'post_type' => 'sometimes|in:question,share',
            'title' => 'required|string|min:10|max:200',
            'body' => 'required|string|min:20',
            'subject_id' => 'nullable|exists:subjects,id',
            'tags' => 'nullable|string|max:200',
            'is_anonymous' => 'nullable|boolean',
            'attachments' => 'nullable|array|max:6',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,mov|max:51200',
            'remove_media_ids' => 'nullable|array',
            'remove_media_ids.*' => 'integer|exists:question_media,id',
        ]);

        $newAttachments = $r->file('attachments', []);
        $currentMediaCount = $question->media()->count();
        $removeCount = count($d['remove_media_ids'] ?? []);
        if (($currentMediaCount - $removeCount + count($newAttachments)) > 6) {
            throw ValidationException::withMessages([
                'attachments' => 'Tổng số tệp đính kèm không được vượt quá 6 tệp.',
            ]);
        }

        foreach ($newAttachments as $file) {
            if (str_starts_with((string) $file->getMimeType(), 'image/') && $file->getSize() > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'attachments' => 'Mỗi ảnh được chọn không vượt quá 5 MB.',
                ]);
            }
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($r, $d, $newAttachments, $question, &$storedPaths) {
                $question->update([
                    'subject_id' => !empty($d['subject_id']) ? $d['subject_id'] : null,
                    'post_type' => $d['post_type'] ?? $question->post_type,
                    'title' => $d['title'],
                    'body' => $d['body'],
                    'is_anonymous' => $r->has('is_anonymous') ? $r->boolean('is_anonymous') : $question->is_anonymous,
                ]);

                // Xoá các tệp đính kèm được chọn
                if (!empty($d['remove_media_ids'])) {
                    $mediaToRemove = $question->media()->whereIn('id', $d['remove_media_ids'])->get();
                    foreach ($mediaToRemove as $media) {
                        Storage::disk('public')->delete($media->path);
                        $media->delete();
                    }
                }

                // Cập nhật thẻ
                $ids = collect(explode(',', $d['tags'] ?? ''))->map(fn ($t) => trim($t))->filter()->unique()->take(5)
                    ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name])->id);
                $question->tags()->sync($ids);

                // Thêm tệp đính kèm mới
                foreach ($newAttachments as $file) {
                    $path = $file->store('questions/' . $question->id, 'public');
                    if ($path === false) {
                        throw new RuntimeException('Không thể lưu tệp đính kèm.');
                    }
                    $storedPaths[] = $path;
                    $question->media()->create([
                        'path' => $path,
                        'mime_type' => $file->getMimeType(),
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        return redirect()->route('questions.show', $question)->with('status', 'Đã cập nhật bài viết thành công.');
    }

    public function show(Question $question)
    {
        abort_if($question->is_hidden, 404);
        $question->increment('view_count');
        $question->load(['user', 'subject', 'tags', 'media']);
        if (auth()->check()) {
            $question->setAttribute('is_saved', $question->bookmarks()->where('user_id', auth()->id())->exists());
        }
        $answers = $question->answers()->where('is_hidden', false)->with('user')
            ->when(auth()->check(), fn ($query) => $query->withExists([
                'bookmarks as is_saved' => fn ($bookmarks) => $bookmarks->where('user_id', auth()->id()),
            ]))
            ->orderByRaw('CASE WHEN id = ? THEN 1 ELSE 0 END DESC', [$question->accepted_answer_id ?? 0])
            ->orderByDesc('score')->get();
        $visible = fn ($c) => $c->where('is_hidden', false)->with('user');
        $question->load(['comments' => $visible]);
        $answers->load(['comments' => $visible]);
        return view('questions.show', compact('question', 'answers'));
    }

    /** Panel bình luận & thảo luận inline — trả về HTML fragment */
    public function commentsPanel(Question $question)
    {
        abort_if($question->is_hidden, 404);
        $visibleComments = fn ($c) => $c->where('is_hidden', false)->with('user')->orderBy('created_at', 'asc')->limit(40);
        $question->load([
            'comments' => $visibleComments,
            'user',
            'answers' => fn ($a) => $a->where('is_hidden', false)
                ->with(['user'])
                ->orderByRaw('CASE WHEN id = ? THEN 1 ELSE 0 END DESC', [$question->accepted_answer_id ?? 0])
                ->orderByDesc('score')
                ->limit(20),
        ]);
        return view('questions.comments-panel', compact('question'));
    }

    public function destroy(Request $r, Question $question)
    {
        abort_unless($question->user_id === $r->user()->id, 403);
        $question->update(['is_hidden' => true]);
        return redirect()->route('questions.index')->with('status', 'Đã thu hồi bài viết.');
    }

    public function togglePin(Request $r, Question $question)
    {
        abort_unless(auth()->check() && auth()->user()->canPinPost(), 403);
        abort_if($question->is_hidden, 404);

        $question->update(['is_pinned' => !$question->is_pinned]);

        $message = $question->is_pinned
            ? 'Đã ghim bài viết lên đầu trang diễn đàn.'
            : 'Đã bỏ ghim bài viết.';

        return back()->with('status', $message);
    }

    // Gợi ý câu hỏi tương tự khi đang gõ tiêu đề
    public function similar(Request $r)
    {
        $t = trim((string) $r->query('title', ''));
        if (mb_strlen($t) < 4) return response()->json([]);
        $query = Question::where('is_hidden', false);
        if (Question::query()->getModel()->getConnection()->getDriverName() === 'mysql') {
            $query->whereRaw(self::FT, [$t]);
        } else {
            $term = '%' . $t . '%';
            $query->where(fn ($q) => $q->where('title', 'like', $term)->orWhere('body', 'like', $term));
        }
        $rows = $query->limit(5)->get(['id', 'title']);
        return response()->json($rows->map(fn ($q) => ['title' => $q->title, 'url' => route('questions.show', $q)]));
    }
}
