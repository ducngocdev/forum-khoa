<?php
namespace App\Http\Controllers;

use App\Models\{Answer, Comment, DirectMessage, Question, Report, User};
use App\Notifications\ForumActivityNotification;
use App\Support\Forum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function store(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:question,answer,comment', 'id' => 'required|integer', 'reason' => 'required|string|min:5|max:255']);
        $target = Forum::resolve($d['type'], $d['id']);
        abort_if(Forum::isHiddenContent($target), 404);

        if ($target->user_id === $r->user()->id) {
            return back()->withErrors(['report' => 'Bạn không thể tự báo cáo nội dung của chính mình.']);
        }

        $report = $this->recordReport($r->user(), $target, $d['reason']);
        if (! $report) {
            return back()->with('status', 'Bạn đã báo cáo nội dung này trước đó.');
        }

        $label = $this->labelFor($target);
        $excerpt = $this->excerptFor($target);
        $url = $this->resolveTargetUrl($target);

        if ($target->user) {
            $target->user->notify(new ForumActivityNotification(
                'reported',
                "{$label} của bạn vừa bị báo cáo",
                "{$label} \"{$excerpt}\" bị báo cáo với lý do: {$d['reason']}",
                $url
            ));
        }

        $this->notifyModerators($r->user(), $label, $excerpt, $d['reason']);

        return back()->with('status', 'Đã gửi báo cáo, kiểm duyệt viên sẽ xem xét.');
    }

    public function storeDirectMessage(Request $r, DirectMessage $message): JsonResponse|RedirectResponse
    {
        abort_unless($message->receiver_id === $r->user()->id, 403);
        abort_if(Forum::isHiddenContent($message), 404);

        $d = $r->validate([
            'reason' => 'required|string|min:5|max:255',
        ]);
        $report = $this->recordReport($r->user(), $message, $d['reason']);

        if (! $report) {
            return response()->json(['message' => 'Bạn đã báo cáo tin nhắn này và báo cáo đang chờ xử lý.'], 409);
        }

        $this->notifyModerators(
            $r->user(),
            'Tin nhắn riêng',
            $this->excerptFor($message),
            $d['reason']
        );

        return response()->json(['success' => true]);
    }

    private function recordReport(User $reporter, Model $target, string $reason): ?Report
    {
        $report = Report::firstOrNew([
            'reporter_id' => $reporter->id,
            'reportable_type' => $target::class,
            'reportable_id' => $target->getKey(),
        ]);

        if ($report->exists && $report->status === 'pending') {
            return null;
        }

        $report->fill([
            'reason' => $reason,
            'status' => 'pending',
            'handled_by' => null,
        ]);
        $report->save();

        return $report;
    }

    private function notifyModerators(User $reporter, string $label, string $excerpt, string $reason): void
    {
        User::whereIn('role', ['admin', 'moderator'])
            ->where('is_banned', false)
            ->whereKeyNot($reporter->id)
            ->get()
            ->each(fn (User $mod) => $mod->notify(new ForumActivityNotification(
                'moderation_report',
                "Có báo cáo vi phạm mới ({$label})",
                "Nội dung \"{$excerpt}\" bị báo cáo: {$reason}",
                route('moderation')
            )));
    }

    private function labelFor(Model $target): string
    {
        return match (true) {
            $target instanceof Question => 'Bài viết',
            $target instanceof Answer => 'Câu trả lời',
            $target instanceof Comment => 'Bình luận',
            $target instanceof DirectMessage => 'Tin nhắn riêng',
            default => 'Nội dung',
        };
    }

    private function excerptFor(Model $target): string
    {
        return Str::limit(strip_tags((string) ($target instanceof Question ? $target->title : $target->body)), 45);
    }

    private function resolveTargetUrl(Question|Answer|Comment|DirectMessage $target): string
    {
        if ($target instanceof Question) {
            return route('questions.show', $target);
        }

        if ($target instanceof Answer) {
            return route('questions.show', $target->question_id) . '#answer-' . $target->id;
        }

        if ($target instanceof DirectMessage) {
            return route('users.show', $target->sender_id);
        }

        $questionId = $target->commentable_type === Question::class
            ? $target->commentable_id
            : $target->commentable?->question_id;

        return $questionId
            ? route('questions.show', $questionId) . '#comment-' . $target->id
            : route('notifications.index');
    }
}
