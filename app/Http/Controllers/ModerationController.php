<?php
namespace App\Http\Controllers;

use App\Models\{Answer, AuditLog, Comment, DirectMessage, ModerationAppeal, Question, Report, Vote};
use App\Notifications\ForumActivityNotification;
use App\Services\{AcceptedAnswerService, ReputationService};
use App\Support\Forum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModerationController extends Controller
{
    private function guard(Request $r) { abort_unless($r->user()->isModerator(), 403); }

    public function index(Request $r)
    {
        $this->guard($r);
        $reports = Report::with(['reporter', 'reportable.user'])->where('status', 'pending')->latest()->paginate(20);
        $appeals = ModerationAppeal::with(['user', 'appealable.user', 'moderationLog.actor'])
            ->where('status', 'pending')
            ->latest()
            ->paginate(20, ['*'], 'appeals_page');
        $suspicious = Vote::with(['user', 'votable.user'])->where('is_suspicious', true)->latest()->limit(20)->get();

        $hiddenQuestions = Question::with('user')->where('is_hidden', true)->latest('updated_at')->limit(15)->get();
        $hiddenAnswers = Answer::with(['user', 'question'])->where('is_hidden', true)->latest('updated_at')->limit(15)->get();
        $hiddenComments = Comment::with('user')->where('is_hidden', true)->latest('updated_at')->limit(15)->get();
        $hiddenMessages = DirectMessage::with('user')->where('is_hidden', true)->latest('updated_at')->limit(15)->get();

        $auditLogs = AuditLog::with('actor')
            ->where('action', 'like', 'moderation.%')
            ->latest()
            ->limit(20)
            ->get();

        return view('moderation.index', compact(
            'reports',
            'appeals',
            'suspicious',
            'hiddenQuestions',
            'hiddenAnswers',
            'hiddenComments',
            'hiddenMessages',
            'auditLogs'
        ));
    }

    public function hide(Request $r, Report $report)
    {
        $this->guard($r);
        DB::transaction(function () use ($r, $report) {
            if ($t = $report->reportable) {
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

                    $label = $lockedTarget instanceof Question
                        ? 'Bài viết'
                        : ($lockedTarget instanceof Answer
                            ? 'Câu trả lời'
                            : ($lockedTarget instanceof DirectMessage ? 'Tin nhắn riêng' : 'Bình luận'));
                    $excerpt = Str::limit(strip_tags((string) ($lockedTarget instanceof Question ? $lockedTarget->title : $lockedTarget->body)), 45);
                    $pointsMessage = $lockedTarget instanceof DirectMessage ? '' : ' và trừ 20 điểm uy tín';
                    $lockedTarget->user?->notify(new ForumActivityNotification(
                        'content_removed',
                        "{$label} của bạn bị ẩn do vi phạm",
                        "{$label} \"{$excerpt}\" đã bị kiểm duyệt viên ẩn{$pointsMessage}.",
                        route('appeals.index')
                    ));

                    AuditLog::record(
                        $r->user(),
                        'moderation.hidden',
                        $lockedTarget,
                        "{$label}: {$excerpt}",
                        $report->reason,
                        array_merge($metadata, ['reputation_penalty' => $penalty])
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
        $label = $target instanceof Question
            ? 'Bài viết: ' . Str::limit($target->title, 45)
            : ($target ? Str::limit($target->body, 45) : 'Nội dung đã xóa');

        AuditLog::record($r->user(), 'moderation.dismissed', $target, $label, $report->reason);

        return back()->with('status', 'Đã bỏ qua báo cáo.');
    }

    public function restore(Request $r, string $type, int $id)
    {
        $this->guard($r);
        $target = Forum::resolve($type, $id);
        $restored = DB::transaction(function () use ($r, $target) {
            $lockedTarget = $target::query()->lockForUpdate()->findOrFail($target->getKey());

            return $this->restoreTarget($r->user(), $lockedTarget, 'Khôi phục nội dung');
        });

        return back()->with('status', $restored ? 'Đã khôi phục nội dung và cập nhật điểm uy tín.' : 'Nội dung này hiện đang hiển thị bình thường.');
    }

    public function destroyHiddenQuestion(Request $r, Question $question)
    {
        $this->guard($r);

        DB::transaction(function () use ($r, $question) {
            $question = Question::query()->lockForUpdate()->findOrFail($question->id);
            abort_unless($question->is_hidden, 409);

            if ($question->acceptedAnswer) {
                AcceptedAnswerService::clearForAnswer($question->acceptedAnswer, false);
            }

            $answerIds = Answer::where('question_id', $question->id)->lockForUpdate()->pluck('id')->all();
            $commentQuery = Comment::where('commentable_type', $question->getMorphClass())
                ->where('commentable_id', $question->id);
            if ($answerIds) {
                $commentQuery->orWhere(fn ($query) => $query
                    ->where('commentable_type', (new Answer())->getMorphClass())
                    ->whereIn('commentable_id', $answerIds));
            }
            $commentIds = $commentQuery->lockForUpdate()->pluck('id')->all();

            foreach ([
                [$question->getMorphClass(), [$question->id]],
                [(new Answer())->getMorphClass(), $answerIds],
                [(new Comment())->getMorphClass(), $commentIds],
            ] as [$type, $ids]) {
                if (! $ids) {
                    continue;
                }

                Vote::where('votable_type', $type)->whereIn('votable_id', $ids)->delete();
                Report::where('reportable_type', $type)->whereIn('reportable_id', $ids)->delete();
            }

            $question->media()->get()->each(fn ($media) => $media->delete());
            Comment::whereIn('id', $commentIds)->delete();
            AuditLog::record(
                $r->user(),
                'moderation.deleted',
                $question,
                'Bài đã thu hồi: ' . $question->title,
                'Xóa vĩnh viễn bài đã thu hồi.'
            );
            $question->delete();
        });

        return back()->with('status', 'Đã xóa vĩnh viễn bài đã thu hồi.');
    }

    public function approveAppeal(Request $r, ModerationAppeal $appeal)
    {
        $this->guard($r);
        $data = $r->validate(['decision_reason' => ['required', 'string', 'min:10', 'max:2000']]);

        DB::transaction(function () use ($r, $appeal, $data) {
            $appeal = ModerationAppeal::query()->lockForUpdate()->findOrFail($appeal->id);
            abort_unless($appeal->status === 'pending', 409);

            $target = $appeal->appealable;
            abort_unless($target, 404);

            $lockedTarget = $target::query()->lockForUpdate()->findOrFail($target->getKey());
            $hideLog = $this->currentModerationHide($lockedTarget);
            abort_unless(
                $hideLog && $hideLog->id === $appeal->moderation_log_id,
                409,
                'Quyết định kiểm duyệt đã thay đổi; khiếu nại này không còn áp dụng.'
            );
            abort_if($hideLog->actor_id === $r->user()->id, 403);
            abort_unless($this->restoreTarget($r->user(), $lockedTarget, $data['decision_reason']), 409);

            $appeal->update([
                'status' => 'approved',
                'handled_by' => $r->user()->id,
                'decision_reason' => $data['decision_reason'],
            ]);

            AuditLog::record(
                $r->user(),
                'moderation.appeal_approved',
                $lockedTarget,
                'Khiếu nại #' . $appeal->id,
                $data['decision_reason'],
                ['appeal_id' => $appeal->id]
            );

            $appeal->user?->notify(new ForumActivityNotification(
                'appeal_approved',
                'Khiếu nại của bạn được chấp nhận',
                'Nội dung đã được khôi phục và khoản phạt uy tín liên quan đã được hoàn lại nếu có.',
                route('appeals.index')
            ));
        });

        return back()->with('status', 'Đã chấp nhận khiếu nại, khôi phục nội dung và hoàn khoản phạt uy tín nếu có.');
    }

    public function rejectAppeal(Request $r, ModerationAppeal $appeal)
    {
        $this->guard($r);
        $data = $r->validate(['decision_reason' => ['required', 'string', 'min:10', 'max:2000']]);

        DB::transaction(function () use ($r, $appeal, $data) {
            $appeal = ModerationAppeal::query()->lockForUpdate()->findOrFail($appeal->id);
            abort_unless($appeal->status === 'pending', 409);
            $target = $appeal->appealable;
            abort_unless($target, 404);
            $lockedTarget = $target::query()->lockForUpdate()->findOrFail($target->getKey());
            $hideLog = $this->currentModerationHide($lockedTarget);
            abort_unless(
                $hideLog && $hideLog->id === $appeal->moderation_log_id,
                409,
                'Quyết định kiểm duyệt đã thay đổi; khiếu nại này không còn áp dụng.'
            );
            abort_if($hideLog->actor_id === $r->user()->id, 403);

            $appeal->update([
                'status' => 'rejected',
                'handled_by' => $r->user()->id,
                'decision_reason' => $data['decision_reason'],
            ]);

            AuditLog::record(
                $r->user(),
                'moderation.appeal_rejected',
                $lockedTarget,
                'Khiếu nại #' . $appeal->id,
                $data['decision_reason'],
                ['appeal_id' => $appeal->id]
            );

            $appeal->user?->notify(new ForumActivityNotification(
                'appeal_rejected',
                'Khiếu nại của bạn đã được xem xét',
                $data['decision_reason'],
                route('appeals.index')
            ));
        });

        return back()->with('status', 'Đã từ chối khiếu nại và lưu lý do xử lý.');
    }

    private function restoreTarget(\App\Models\User $actor, \Illuminate\Database\Eloquent\Model $target, string $reason): bool
    {
        if (! $target->getAttribute('is_hidden')) {
            return false;
        }

        $hideLog = AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->where('action', 'moderation.hidden')
            ->latest('id')
            ->first();
        $hasLaterRestore = $hideLog && AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->where('action', 'moderation.restored')
            ->where('id', '>', $hideLog->id)
            ->exists();
        $refund = $hideLog && ! $hasLaterRestore
            ? (int) ($hideLog->metadata['reputation_penalty'] ?? 0)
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
        if ($refund > 0 && $target->user) {
            ReputationService::give($target->user, $refund, 'content_restored', $target);
        }

        $label = $target instanceof Question
            ? 'Bài viết'
            : ($target instanceof Answer
                ? 'Câu trả lời'
                : ($target instanceof DirectMessage ? 'Tin nhắn riêng' : 'Bình luận'));
        $excerpt = Str::limit(strip_tags((string) ($target instanceof Question ? $target->title : $target->body)), 45);
        $url = $target instanceof Question
            ? route('questions.show', $target)
            : ($target instanceof Answer ? route('questions.show', $target->question_id) . '#answer-' . $target->id : route('appeals.index'));

        $target->user?->notify(new ForumActivityNotification(
            'content_restored',
            "{$label} của bạn đã được khôi phục",
            $refund > 0
                ? "{$label} \"{$excerpt}\" đã được khôi phục; {$refund} điểm uy tín bị trừ đã được hoàn lại."
                : "{$label} \"{$excerpt}\" đã được kiểm duyệt viên mở hiển thị trở lại.",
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
                'accepted_answer_restored' => $acceptedAnswerRestored,
            ]
        );

        return true;
    }

    private function currentModerationHide(\Illuminate\Database\Eloquent\Model $target): ?AuditLog
    {
        if (! $target->getAttribute('is_hidden')) {
            return null;
        }

        $hideLog = AuditLog::where('target_type', $target::class)
            ->where('target_id', $target->getKey())
            ->where('action', 'moderation.hidden')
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
