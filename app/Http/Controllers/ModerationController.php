<?php
namespace App\Http\Controllers;

use App\Models\{Answer, AuditLog, Book, Comment, DirectMessage, Question, Report, User, Vote};
use App\Notifications\ForumActivityNotification;
use App\Services\{AcceptedAnswerService, ReputationService, VoteService};
use App\Support\Forum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\{DB, File};
use Illuminate\Support\Str;

class ModerationController extends Controller
{
    private function guard(Request $r) { abort_unless($r->user()->isModerator(), 403); }

    public function index(Request $r)
    {
        $this->guard($r);
        $reports = Report::with(['reporter', 'reportable.user'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(4)
            ->withQueryString();
        $suspicious = Vote::with(['user', 'votable.user'])
            ->where('is_suspicious', true)
            ->latest()
            ->paginate(4, ['*'], 'suspicious_page')
            ->withQueryString();

        $hiddenTypes = [
            'question' => ['model' => Question::class, 'label' => 'Bài viết', 'text' => 'title'],
            'answer' => ['model' => Answer::class, 'label' => 'Câu trả lời', 'text' => 'body'],
            'comment' => ['model' => Comment::class, 'label' => 'Bình luận', 'text' => 'body'],
            'message' => ['model' => DirectMessage::class, 'label' => 'Tin nhắn riêng', 'text' => 'body'],
            'book' => ['model' => Book::class, 'label' => 'Bài đăng sách', 'text' => 'title'],
        ];
        $hiddenQuery = Question::query()
            ->where('is_hidden', true)
            ->selectRaw("'question' as type, id, updated_at")
            ->unionAll(Answer::query()->where('is_hidden', true)->selectRaw("'answer' as type, id, updated_at"))
            ->unionAll(Comment::query()->where('is_hidden', true)->selectRaw("'comment' as type, id, updated_at"))
            ->unionAll(DirectMessage::query()->where('is_hidden', true)->selectRaw("'message' as type, id, updated_at"))
            ->unionAll(Book::query()->where('is_hidden', true)->selectRaw("'book' as type, id, updated_at"));
        /** @var LengthAwarePaginator<int, \stdClass> $hiddenRowsPaginator */
        $hiddenRowsPaginator = DB::query()
            ->fromSub($hiddenQuery, 'hidden_items')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(4, ['*'], 'hidden_page')
            ->withQueryString();

        $hiddenModels = [];
        foreach ($hiddenRowsPaginator->getCollection()->groupBy('type') as $type => $rows) {
            $model = $hiddenTypes[$type]['model'];
            $hiddenModels[$type] = $model::with('user')
                ->where('is_hidden', true)
                ->whereKey($rows->pluck('id'))
                ->get()
                ->keyBy('id');
        }
        $hiddenEntries = [];
        foreach ($hiddenRowsPaginator->getCollection() as $row) {
            $item = $hiddenModels[$row->type]->get($row->id);
            if ($item) {
                $withdrawalLog = $this->currentWithdrawalLog($item);
                $hiddenEntries[] = [
                    'type' => $row->type,
                    'label' => $hiddenTypes[$row->type]['label'],
                    'item' => $item,
                    'text' => $item->{$hiddenTypes[$row->type]['text']},
                    'reason' => $withdrawalLog?->reason,
                ];
            }
        }
        $hiddenItems = new LengthAwarePaginator(
            $hiddenEntries,
            $hiddenRowsPaginator->total(),
            $hiddenRowsPaginator->perPage(),
            $hiddenRowsPaginator->currentPage(),
            ['path' => $r->url(), 'query' => $r->query(), 'pageName' => 'hidden_page']
        );

        $auditLogs = AuditLog::with('actor')
            ->where('action', 'like', 'moderation.%')
            ->latest()
            ->paginate(4, ['*'], 'audit_page')
            ->withQueryString();

        return view('moderation.index', compact(
            'reports',
            'suspicious',
            'hiddenItems',
            'auditLogs'
        ));
    }

    public function approveSuspiciousVote(Request $r, Vote $vote)
    {
        $this->guard($r);

        try {
            VoteService::approveSuspiciousVote($r->user(), $vote);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Đã duyệt phiếu; điểm bài viết và điểm uy tín đã được cập nhật.');
    }

    public function removeSuspiciousVote(Request $r, Vote $vote)
    {
        $this->guard($r);

        try {
            VoteService::removeSuspiciousVote($r->user(), $vote);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Đã loại bỏ phiếu nghi vấn; phiếu không được tính điểm.');
    }

    public function hide(Request $r, Report $report)
    {
        $this->guard($r);
        $reason = $r->validate([
            'moderation_reason' => 'required|string|min:5|max:255',
        ])['moderation_reason'];

        DB::transaction(function () use ($r, $report, $reason) {
            if ($t = $report->reportable) {
                if ($t instanceof Answer) {
                    Question::query()->lockForUpdate()->findOrFail($t->question_id);
                }
                $lockedTarget = $t::whereKey($t->id)->lockForUpdate()->first();
                if ($lockedTarget && ! $lockedTarget->is_hidden) {
                    $metadata = [];
                    if ($lockedTarget instanceof Answer) {
                        AcceptedAnswerService::clearForAnswer($lockedTarget);
                    } elseif ($lockedTarget instanceof Question && $lockedTarget->acceptedAnswer) {
                        $metadata['accepted_answer_id_before_hide'] = $lockedTarget->accepted_answer_id;
                        $metadata['accepted_at_before_hide'] = $lockedTarget->accepted_at?->toIso8601String();
                        AcceptedAnswerService::clearForAnswer($lockedTarget->acceptedAnswer);
                    }
                    $lockedTarget->update(['is_hidden' => true]);
                    $penalty = $lockedTarget instanceof DirectMessage ? 0 : 20;
                    if ($penalty > 0) {
                        ReputationService::give($lockedTarget->user, -$penalty, 'content_removed', $lockedTarget);
                    }

                    $label = match (true) {
                        $lockedTarget instanceof Question => 'Bài viết',
                        $lockedTarget instanceof Answer => 'Câu trả lời',
                        $lockedTarget instanceof DirectMessage => 'Tin nhắn riêng',
                        $lockedTarget instanceof Book => 'Bài đăng sách',
                        default => 'Bình luận',
                    };
                    $text = $lockedTarget instanceof Question || $lockedTarget instanceof Book
                        ? $lockedTarget->title
                        : $lockedTarget->body;
                    $excerpt = Str::limit(strip_tags((string) $text), 45);
                    $pointsMessage = $lockedTarget instanceof DirectMessage ? '' : ' và trừ 20 điểm uy tín';
                    $lockedTarget->user?->notify(new ForumActivityNotification(
                        'content_removed',
                        "{$label} của bạn đã bị ẩn",
                        "{$label} \"{$excerpt}\" đã bị quản trị viên ẩn{$pointsMessage}. Lý do: {$reason}",
                        route('withdrawn.show', [
                            'type' => Forum::typeFor($lockedTarget),
                            'id' => $lockedTarget->getKey(),
                        ])
                    ));

                    AuditLog::record(
                        $r->user(),
                        'moderation.hidden',
                        $lockedTarget,
                        "{$label}: {$excerpt}",
                        $reason,
                        array_merge($metadata, [
                            'reputation_penalty' => $penalty,
                            'reason_source' => 'moderator',
                        ])
                    );
                }
            }
            Report::where('reportable_type', $report->reportable_type)->where('reportable_id', $report->reportable_id)
                ->where('status', 'pending')->update(['status' => 'resolved', 'handled_by' => $r->user()->id]);
        });
        return back()->with('status', 'Đã ẩn nội dung vi phạm.');
    }

    public function dismiss(Request $r, Report $report)
    {
        $this->guard($r);
        $report->update(['status' => 'rejected', 'handled_by' => $r->user()->id]);

        $target = $report->reportable;
        $label = $target
            ? match (true) {
                $target instanceof Question => 'Bài viết: ' . Str::limit($target->title, 45),
                $target instanceof Book => 'Bài đăng sách: ' . Str::limit($target->title, 45),
                $target instanceof Answer => 'Câu trả lời: ' . Str::limit($target->body, 45),
                $target instanceof DirectMessage => 'Tin nhắn riêng: ' . Str::limit($target->body, 45),
                default => 'Bình luận: ' . Str::limit($target->body, 45),
            }
            : 'Nội dung đã xóa';

        AuditLog::record($r->user(), 'moderation.dismissed', $target, $label, $report->reason);

        return back()->with('status', 'Đã bỏ qua báo cáo.');
    }

    public function restore(Request $r, string $type, int $id)
    {
        $this->guard($r);
        $target = Forum::resolve($type, $id);
        $restored = DB::transaction(function () use ($r, $target) {
            if ($target instanceof Answer) {
                Question::query()->lockForUpdate()->findOrFail($target->question_id);
            }
            $lockedTarget = $target::query()->lockForUpdate()->findOrFail($target->getKey());

            return $this->restoreTarget($r->user(), $lockedTarget, 'Khôi phục nội dung');
        });

        return back()->with('status', $restored ? 'Đã khôi phục nội dung và cập nhật điểm uy tín.' : 'Nội dung này hiện đang hiển thị bình thường.');
    }

    public function destroyHiddenQuestion(Request $r, Question $question)
    {
        $this->guard($r);

        DB::transaction(function () use ($r, $question) {
            $lockedQuestion = Question::query()->lockForUpdate()->findOrFail($question->id);
            abort_unless($lockedQuestion->is_hidden, 409);

            $this->deleteHiddenTarget($r->user(), $lockedQuestion);
        });

        return back()->with('status', 'Đã xóa vĩnh viễn bài đã thu hồi.');
    }

    public function destroyHidden(Request $r, string $type, int $id)
    {
        $this->guard($r);
        $target = Forum::resolve($type, $id);

        $label = DB::transaction(function () use ($r, $target) {
            $lockedTarget = $target::query()->lockForUpdate()->findOrFail($target->getKey());
            abort_unless($lockedTarget->is_hidden, 409);

            return $this->deleteHiddenTarget($r->user(), $lockedTarget);
        });

        return back()->with('status', "Đã xóa vĩnh viễn {$label} đã thu hồi.");
    }

    public function destroyAllHidden(Request $r)
    {
        $this->guard($r);

        $deletedCount = DB::transaction(function () use ($r) {
            $count = 0;

            foreach ([Question::class, Answer::class, Comment::class, DirectMessage::class, Book::class] as $modelClass) {
                $items = $modelClass::query()
                    ->where('is_hidden', true)
                    ->lockForUpdate()
                    ->get();

                foreach ($items as $item) {
                    $this->deleteHiddenTarget($r->user(), $item);
                    $count++;
                }
            }

            return $count;
        });

        if ($deletedCount === 0) {
            return back()->with('status', 'Hiện không có nội dung đã thu hồi nào để xóa.');
        }

        return back()->with('status', "Đã xóa vĩnh viễn toàn bộ {$deletedCount} nội dung đã thu hồi.");
    }

    public function destroyAuditLog(Request $r, AuditLog $auditLog)
    {
        $this->guard($r);
        abort_unless(str_starts_with((string) $auditLog->action, 'moderation.'), 404);

        $auditLog->delete();

        return back()->with('status', 'Đã xóa nhật ký kiểm duyệt.');
    }

    public function destroyAllAuditLogs(Request $r)
    {
        $this->guard($r);

        $deletedCount = AuditLog::where('action', 'like', 'moderation.%')->delete();
        if ($deletedCount === 0) {
            return back()->with('status', 'Hiện không có nhật ký kiểm duyệt nào để xóa.');
        }

        return back()->with('status', "Đã xóa vĩnh viễn toàn bộ {$deletedCount} nhật ký kiểm duyệt.");
    }

    private function deleteHiddenTarget(User $actor, Model $target): string
    {
        if ($target instanceof Question) {
            if ($target->acceptedAnswer) {
                AcceptedAnswerService::clearForAnswer($target->acceptedAnswer, false);
            }

            $answerIds = Answer::where('question_id', $target->id)->lockForUpdate()->pluck('id')->all();
            $commentQuery = Comment::where('commentable_type', $target->getMorphClass())
                ->where('commentable_id', $target->id);
            if ($answerIds) {
                $commentQuery->orWhere(fn ($query) => $query
                    ->where('commentable_type', (new Answer())->getMorphClass())
                    ->whereIn('commentable_id', $answerIds));
            }
            $commentIds = $commentQuery->lockForUpdate()->pluck('id')->all();

            $this->deleteMorphRelations([
                [$target->getMorphClass(), [$target->id]],
                [(new Answer())->getMorphClass(), $answerIds],
                [(new Comment())->getMorphClass(), $commentIds],
            ]);

            $target->media()->get()->each(fn ($media) => $media->delete());
            if ($commentIds) {
                Comment::whereIn('id', $commentIds)->delete();
            }

            AuditLog::record(
                $actor,
                'moderation.deleted',
                $target,
                'Bài đã thu hồi: ' . $target->title,
                'Xóa vĩnh viễn bài đã thu hồi.'
            );
            $target->delete();

            return 'bài viết';
        }

        if ($target instanceof Answer) {
            AcceptedAnswerService::clearForAnswer($target, false);

            $commentIds = Comment::where('commentable_type', $target->getMorphClass())
                ->where('commentable_id', $target->id)
                ->lockForUpdate()
                ->pluck('id')
                ->all();

            $this->deleteMorphRelations([
                [$target->getMorphClass(), [$target->id]],
                [(new Comment())->getMorphClass(), $commentIds],
            ]);

            if ($commentIds) {
                Comment::whereIn('id', $commentIds)->delete();
            }

            AuditLog::record(
                $actor,
                'moderation.deleted',
                $target,
                'Câu trả lời đã thu hồi: ' . Str::limit(strip_tags((string) $target->body), 80),
                'Xóa vĩnh viễn câu trả lời đã thu hồi.'
            );
            $target->delete();

            return 'câu trả lời';
        }

        if ($target instanceof Comment) {
            $this->deleteMorphRelations([
                [$target->getMorphClass(), [$target->id]],
            ]);

            AuditLog::record(
                $actor,
                'moderation.deleted',
                $target,
                'Bình luận đã thu hồi: ' . Str::limit(strip_tags((string) $target->body), 80),
                'Xóa vĩnh viễn bình luận đã thu hồi.'
            );
            $target->delete();

            return 'bình luận';
        }

        if ($target instanceof DirectMessage) {
            Report::where('reportable_type', $target->getMorphClass())
                ->where('reportable_id', $target->id)
                ->delete();

            AuditLog::record(
                $actor,
                'moderation.deleted',
                $target,
                'Tin nhắn riêng đã thu hồi: ' . Str::limit(strip_tags((string) $target->body), 80),
                'Xóa vĩnh viễn tin nhắn đã thu hồi.'
            );
            $target->delete();

            return 'tin nhắn riêng';
        }

        if ($target instanceof Book) {
            $imagePath = $target->image_path;
            AuditLog::record(
                $actor,
                'moderation.deleted',
                $target,
                'Bài đăng sách đã thu hồi: ' . Str::limit($target->title, 80),
                'Xóa vĩnh viễn bài đăng sách đã thu hồi.'
            );
            $target->delete();
            if ($imagePath) {
                File::delete(storage_path('app/public/' . $imagePath));
            }

            return 'bài đăng sách';
        }

        abort(404);
    }

    /**
     * @param array<int, array{0: string, 1: array<int, int>}> $targets
     */
    private function deleteMorphRelations(array $targets): void
    {
        foreach ($targets as [$type, $ids]) {
            if (! $ids) {
                continue;
            }

            Vote::where('votable_type', $type)->whereIn('votable_id', $ids)->delete();
            Report::where('reportable_type', $type)->whereIn('reportable_id', $ids)->delete();
        }
    }

    private function restoreTarget(\App\Models\User $actor, \Illuminate\Database\Eloquent\Model $target, string $reason): bool
    {
        if (! $target->getAttribute('is_hidden')) {
            return false;
        }

        $hideLog = AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->whereIn('action', ['moderation.hidden', 'content.withdrawn'])
            ->latest('id')
            ->first();
        $hasLaterRestore = $hideLog && AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->where('action', 'moderation.restored')
            ->where('id', '>', $hideLog->id)
            ->exists();
        $activeHide = $hideLog && ! $hasLaterRestore;
        $refund = $activeHide && $hideLog->action === 'moderation.hidden'
            ? (int) ($hideLog->metadata['reputation_penalty'] ?? 0)
            : 0;
        $voteRefund = $activeHide
            ? -(int) ($hideLog->metadata['vote_reputation_change'] ?? 0)
            : 0;

        $target->update(['is_hidden' => false]);
        $acceptedAnswerRestored = false;
        $acceptedAnswerId = $hideLog?->metadata['accepted_answer_id_before_hide'] ?? null;
        if ($target instanceof Question && $acceptedAnswerId) {
            $answer = Answer::where('question_id', $target->id)
                ->whereKey($acceptedAnswerId)
                ->where('is_hidden', false)
                ->first();
            if ($answer) {
                $acceptedAnswerRestored = AcceptedAnswerService::restoreFromModeration(
                    $target,
                    $answer,
                    $hideLog->metadata['accepted_at_before_hide'] ?? null
                );
            }
        }
        if ($target instanceof Answer && $acceptedAnswerId) {
            $question = Question::whereKey($target->question_id)
                ->where('is_hidden', false)
                ->first();
            if ($question) {
                $acceptedAnswerRestored = AcceptedAnswerService::restoreFromModeration(
                    $question,
                    $target,
                    $hideLog->metadata['accepted_at_before_hide'] ?? null
                );
            }
        }
        if ($refund > 0 && $target->user) {
            ReputationService::give($target->user, $refund, 'content_restored', $target);
        }
        if ($voteRefund !== 0 && $target->user) {
            ReputationService::give($target->user, $voteRefund, 'content_restored', $target);
        }

        $label = $target instanceof Question
            ? 'Bài viết'
            : ($target instanceof Answer
                ? 'Câu trả lời'
                : ($target instanceof DirectMessage
                    ? 'Tin nhắn riêng'
                    : ($target instanceof Book ? 'Bài đăng sách' : 'Bình luận')));
        $excerpt = Str::limit(strip_tags((string) ($target instanceof Question || $target instanceof Book ? $target->title : $target->body)), 45);
        $url = $target instanceof Question
            ? route('questions.show', $target)
            : ($target instanceof Answer
                ? route('questions.show', $target->question_id) . '#answer-' . $target->id
                : ($target instanceof Book ? route('books.index') : route('notifications.index')));

        $restoreMessage = "{$label} \"{$excerpt}\" đã được khôi phục.";
        if ($refund > 0) {
            $restoreMessage .= " {$refund} điểm uy tín bị trừ đã được hoàn lại.";
        }
        if ($voteRefund > 0) {
            $restoreMessage .= " {$voteRefund} điểm uy tín từ phiếu bầu đã được hoàn lại.";
        } elseif ($voteRefund < 0) {
            $restoreMessage .= ' Điểm uy tín đã được điều chỉnh theo các phiếu bầu trước đó.';
        }

        $target->user?->notify(new ForumActivityNotification(
            'content_restored',
            "{$label} của bạn đã được khôi phục",
            $restoreMessage,
            $url
        ));

        AuditLog::record(
            $actor,
            'moderation.restored',
            $target,
            "{$label}: {$excerpt}",
            $reason,
            [
                'reputation_refund' => $refund,
                'vote_reputation_refund' => $voteRefund,
                'accepted_answer_restored' => $acceptedAnswerRestored,
            ]
        );

        return true;
    }

    private function currentWithdrawalLog(Model $target): ?AuditLog
    {
        if (! $target->getAttribute('is_hidden')) {
            return null;
        }

        $hideLog = AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->whereIn('action', ['moderation.hidden', 'content.withdrawn'])
            ->latest('id')
            ->first();

        if (! $hideLog) {
            return null;
        }

        $restored = AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->where('action', 'moderation.restored')
            ->where('id', '>', $hideLog->id)
            ->exists();

        return $restored ? null : $hideLog;
    }
}
