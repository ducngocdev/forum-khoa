<?php
namespace App\Http\Controllers;

use App\Models\{AuditLog, Question, Subject, Tag};
use App\Services\{AcceptedAnswerService, VoteService};
use App\Support\{Forum, QuestionSimilarity};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class QuestionController extends Controller
{
    private const FT = 'MATCH(title, body) AGAINST (? IN NATURAL LANGUAGE MODE)';

    public function index(Request $r)
    {
        $q = Question::with(['user', 'subject', 'tags', 'media'])->withCount([
            'answers' => fn ($answers) => $answers->where('is_hidden', false),
            'comments',
        ])->where('is_hidden', false);
        if ($r->user()) {
            $q->with(['votes' => fn ($votes) => $votes->where('user_id', $r->user()->id)])
                ->withExists(['bookmarks as is_saved' => fn ($bookmarks) => $bookmarks->where('user_id', $r->user()->id)]);
        }
        if ($r->filled('post_type') && in_array($r->post_type, ['question', 'share'], true)) {
            $q->where('post_type', $r->post_type);
        }
        if ($s = trim((string) $r->q)) {
            $keywords = QuestionSimilarity::extractKeywords($s);
            $dVariant = str_replace(['d', 'D'], ['đ', 'Đ'], $s);

            if ($q->getModel()->getConnection()->getDriverName() === 'mysql') {
                $q->where(function ($query) use ($s, $dVariant, $keywords) {
                    $query->whereRaw(self::FT, [$s])
                        ->orWhere('title', 'like', '%' . $s . '%')
                        ->orWhere('body', 'like', '%' . $s . '%');

                    if ($dVariant !== $s) {
                        $query->orWhere('title', 'like', '%' . $dVariant . '%')
                            ->orWhere('body', 'like', '%' . $dVariant . '%');
                    }

                    foreach ($keywords as $keyword) {
                        $query->orWhere('title', 'like', '%' . $keyword . '%')
                            ->orWhere('body', 'like', '%' . $keyword . '%');
                    }
                })
                    ->orderByDesc('is_pinned')
                    ->orderByRaw('CASE WHEN title LIKE ? THEN 1 ELSE 0 END DESC', ['%' . $s . '%'])
                    ->orderByRaw(self::FT . ' DESC', [$s])
                    ->latest();
            } else {
                $matchedIds = Question::where('is_hidden', false)
                    ->get(['id', 'title', 'body'])
                    ->filter(fn (Question $item) => QuestionSimilarity::matchesSearchText($s, $item->title, $item->body))
                    ->pluck('id')
                    ->all();

                $q->orderByDesc('is_pinned')
                    ->whereIn('id', $matchedIds ?: [0])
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
            'topUsers' => Forum::topContributors(5),
        ]);
    }

    public function searchSuggestions(Request $r)
    {
        $validated = $r->validate([
            'q' => 'required|string|max:100',
            'page' => 'sometimes|integer|min:1|max:1000',
        ]);
        $term = trim($validated['q']);
        if ($term === '') {
            return response()->json(['items' => [], 'current_page' => 1, 'last_page' => 1]);
        }

        $like = '%' . $term . '%';
        $paginator = Question::query()
            ->where('is_hidden', false)
            ->where(fn ($query) => $query
                ->where('title', 'like', $like)
                ->orWhere('body', 'like', $like))
            ->orderByDesc('is_pinned')
            ->latest()
            ->orderByDesc('id')
            ->paginate(4, ['id', 'title', 'body'], 'page', $validated['page'] ?? 1);

        $items = $paginator->getCollection()
            ->map(fn ($question) => [
                'title' => $question->title,
                'excerpt' => Str::limit(strip_tags($question->body), 120),
                'url' => route('questions.show', $question),
            ])
            ->values();

        return response()->json([
            'items' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => max(1, $paginator->lastPage()),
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
            'title' => 'required|string', 'body' => 'required|string',
            'subject_id' => 'nullable|exists:subjects,id', 'tags' => 'nullable|string|max:200',
            'attachments' => 'nullable|array|max:6',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,mov,m4v,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,rar,7z|max:51200',
        ]);

        if (Forum::hasRecentDuplicate(Question::query(), $r->user()->id, 'title', $d['title'])) {
            throw ValidationException::withMessages([
                'title' => 'Bạn vừa đăng bài viết có tiêu đề này trong ít phút qua, vui lòng tránh đăng trùng lặp.',
            ]);
        }

        $attachments = $r->file('attachments', []);
        $this->validateAttachments($attachments);

        $storedPaths = [];
        try {
            $question = DB::transaction(function () use ($r, $d, $attachments, &$storedPaths) {
                $question = Question::create([
                    'user_id' => $r->user()->id,
                    'subject_id' => !empty($d['subject_id']) ? $d['subject_id'] : null,
                    'post_type' => $d['post_type'] ?? 'question',
                    'title' => $d['title'],
                    'body' => $d['body'],
                    'is_anonymous' => false,
                ]);
                $this->syncTags($question, $d['tags'] ?? '');
                $this->storeQuestionAttachments($question, $attachments, $storedPaths);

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
            'title' => 'required|string',
            'body' => 'required|string',
            'subject_id' => 'nullable|exists:subjects,id',
            'tags' => 'nullable|string|max:200',
            'attachments' => 'nullable|array|max:6',
            'attachments.*' => 'file|mimes:jpg,jpeg,png,gif,webp,mp4,webm,mov,m4v,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,zip,rar,7z|max:51200',
            'remove_media_ids' => 'nullable|array',
            'remove_media_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('question_media', 'id')->where(
                    fn ($query) => $query->where('question_id', $question->id)
                ),
            ],
        ]);

        $newAttachments = $r->file('attachments', []);
        $this->validateAttachments($newAttachments);

        $storedPaths = [];
        $removedPaths = [];
        try {
            DB::transaction(function () use ($r, $d, $newAttachments, $question, &$storedPaths, &$removedPaths) {
                $lockedQuestion = Question::query()->lockForUpdate()->findOrFail($question->id);
                $removeMediaIds = $d['remove_media_ids'] ?? [];
                $currentMediaCount = $lockedQuestion->media()->count();
                $removeCount = $lockedQuestion->media()->whereIn('id', $removeMediaIds)->count();

                if ($removeCount !== count($removeMediaIds)) {
                    throw ValidationException::withMessages([
                        'remove_media_ids' => 'Một hoặc nhiều tệp không còn thuộc bài viết này.',
                    ]);
                }

                if ($newAttachments && ($currentMediaCount - $removeCount + count($newAttachments)) > 6) {
                    throw ValidationException::withMessages([
                        'attachments' => 'Tổng số tệp đính kèm không được vượt quá 6 tệp.',
                    ]);
                }

                $lockedQuestion->update([
                    'subject_id' => !empty($d['subject_id']) ? $d['subject_id'] : null,
                    'post_type' => $d['post_type'] ?? $question->post_type,
                    'title' => $d['title'],
                    'body' => $d['body'],
                ]);

                // Xoá các tệp đính kèm được chọn
                if ($removeMediaIds) {
                    $mediaToRemove = $lockedQuestion->media()->whereIn('id', $removeMediaIds)->get();
                    $removedPaths = array_merge($removedPaths, $mediaToRemove->pluck('path')->all());
                    $lockedQuestion->media()->whereIn('id', $removeMediaIds)->delete();
                }

                // Cập nhật thẻ
                $this->syncTags($lockedQuestion, $d['tags'] ?? '');

                // Thêm tệp đính kèm mới
                $this->storeQuestionAttachments($lockedQuestion, $newAttachments, $storedPaths);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        Storage::disk('public')->delete($removedPaths);

        return redirect()->route('questions.show', $question)->with('status', 'Đã cập nhật bài viết thành công.');
    }

    public function show(Question $question)
    {
        abort_if($question->is_hidden, 404);
        $viewer = auth()->user();
        if ($viewer && $viewer->id !== $question->user_id) {
            DB::transaction(function () use ($question, $viewer) {
                $inserted = DB::table('question_views')->insertOrIgnore([
                    'question_id' => $question->id,
                    'user_id' => $viewer->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($inserted === 1) {
                    $question->increment('view_count');
                }
            });
        }
        $question->load(['user', 'subject', 'tags', 'media']);
        if (auth()->check()) {
            $question->setAttribute('is_saved', $question->bookmarks()->where('user_id', auth()->id())->exists());
        }
        $answers = $question->answers()->where('is_hidden', false)->with('user')
            ->when(auth()->check(), fn ($query) => $query->withExists([
                'bookmarks as is_saved' => fn ($bookmarks) => $bookmarks->where('user_id', auth()->id()),
            ]))
            ->orderByRaw('CASE WHEN id = ? THEN 1 ELSE 0 END DESC', [$question->accepted_answer_id ?? 0])
            ->orderByDesc('score')
            ->paginate(20)
            ->withQueryString();
        $visible = fn ($c) => $c->where('is_hidden', false)->with('user');
        $question->load(['comments' => $visible]);
        $answers->getCollection()->load(['comments' => $visible]);

        $relatedQuestions = Question::query()
            ->where('is_hidden', false)
            ->where('id', '!=', $question->id)
            ->when(
                $question->subject_id,
                fn ($query) => $query->where('subject_id', $question->subject_id),
            )
            ->with(['subject'])
            ->withCount(['answers' => fn ($query) => $query->where('is_hidden', false)])
            ->orderByDesc('score')
            ->latest()
            ->limit(4)
            ->get();

        if ($relatedQuestions->isEmpty() && $question->subject_id) {
            $relatedQuestions = Question::query()
                ->where('is_hidden', false)
                ->where('id', '!=', $question->id)
                ->with(['subject'])
                ->withCount(['answers' => fn ($query) => $query->where('is_hidden', false)])
                ->latest()
                ->limit(4)
                ->get();
        }

        return view('questions.show', compact('question', 'answers', 'relatedQuestions'));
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
        abort_unless($question->user_id === $r->user()->id || $r->user()->isModerator(), 403);
        DB::transaction(function () use ($question, $r) {
            $lockedQuestion = Question::query()->lockForUpdate()->findOrFail($question->id);
            abort_if($lockedQuestion->is_hidden, 404);

            $metadata = [];
            if ($lockedQuestion->acceptedAnswer) {
                $metadata['accepted_answer_id_before_hide'] = $lockedQuestion->accepted_answer_id;
                $metadata['accepted_at_before_hide'] = $lockedQuestion->accepted_at?->toIso8601String();
                AcceptedAnswerService::clearForAnswer($lockedQuestion->acceptedAnswer, false);
            }
            $metadata['vote_reputation_change'] = VoteService::revokeReputationForContent($lockedQuestion);
            $lockedQuestion->update(['is_hidden' => true]);
            AuditLog::record(
                $r->user(),
                'content.withdrawn',
                $lockedQuestion,
                'Bài viết: ' . Str::limit($lockedQuestion->title, 45),
                'Tác giả thu hồi bài viết.',
                $metadata
            );
        });
        return redirect()->route('questions.index')->with('status', 'Đã thu hồi bài viết; điểm uy tín từ các bình chọn trên bài đã được điều chỉnh.');
    }

    private function syncTags(Question $question, ?string $rawTags): void
    {
        $ids = collect(explode(',', (string) $rawTags))
            ->map(fn ($tag) => trim($tag))
            ->filter()
            ->map(function (string $name) {
                $slugSource = preg_replace(['/\+\+/u', '/#/u', '/&/u'], ['pp', 'sharp', ' and '], mb_strtolower($name, 'UTF-8'));
                $slug = Str::slug((string) $slugSource);

                return $slug !== '' ? ['slug' => $slug, 'name' => $name] : null;
            })
            ->filter()
            ->unique('slug')
            ->take(5)
            ->map(fn (array $tag) => Tag::firstOrCreate(['slug' => $tag['slug']], ['name' => $tag['name']])->id)
            ->values();

        $question->tags()->sync($ids);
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
        if (mb_strlen($t) < 4) {
            return response()->json([]);
        }

        $keywords = QuestionSimilarity::extractKeywords($t);
        if ($keywords === []) {
            return response()->json([]);
        }

        $query = Question::where('is_hidden', false);
        if (Question::query()->getModel()->getConnection()->getDriverName() === 'mysql') {
            $query->where(function ($q) use ($keywords, $t) {
                foreach ($keywords as $keyword) {
                    $q->orWhere('title', 'like', '%' . $keyword . '%');
                }
                $q->orWhereRaw(self::FT, [$t]);
            })->orderByRaw(self::FT . ' DESC', [$t]);
            $candidates = $query->limit(40)->get(['id', 'title']);
        } else {
            $candidates = $query->latest()->limit(200)->get(['id', 'title']);
        }

        $rows = QuestionSimilarity::rank($t, $candidates, 5);

        return response()->json($rows->map(fn ($q) => [
            'title' => $q->title,
            'url' => route('questions.show', $q),
        ]));
    }

    /**
     * Validate per-type size limits for uploaded images, videos, and files.
     *
     * @param array<int, \Illuminate\Http\UploadedFile> $files
     */
    private function validateAttachments(array $files): void
    {
        foreach ($files as $file) {
            $mime = (string) $file->getMimeType();
            if (str_starts_with($mime, 'image/') && $file->getSize() > 5 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'attachments' => 'Mỗi ảnh được chọn không vượt quá 5 MB.',
                ]);
            }

            if (! str_starts_with($mime, 'image/') && ! str_starts_with($mime, 'video/') && $file->getSize() > 20 * 1024 * 1024) {
                throw ValidationException::withMessages([
                    'attachments' => 'Mỗi tệp tài liệu được chọn không vượt quá 20 MB.',
                ]);
            }
        }
    }

    /**
     * Store uploaded attachments on disk and record their metadata.
     *
     * @param array<int, \Illuminate\Http\UploadedFile> $files
     * @param array<int, string> $storedPaths
     */
    private function storeQuestionAttachments(Question $question, array $files, array &$storedPaths): void
    {
        foreach ($files as $file) {
            $path = $file->store('questions/' . $question->id, 'public');
            if ($path === false) {
                throw new RuntimeException('Không thể lưu tệp đính kèm.');
            }

            $storedPaths[] = $path;
            $question->media()->create([
                'path' => $path,
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'original_name' => $file->getClientOriginalName(),
            ]);
        }
    }
}
