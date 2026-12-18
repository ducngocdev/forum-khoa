<?php

namespace App\Http\Controllers;

use App\Models\{Answer, Comment, DirectMessage, ModerationAppeal, Question};
use App\Support\Forum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppealController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $items = collect()
            ->merge($user->questions()->where('is_hidden', true)->get()->map(fn ($item) => $this->item('question', 'Bài viết', $item)))
            ->merge($user->answers()->where('is_hidden', true)->get()->map(fn ($item) => $this->item('answer', 'Câu trả lời', $item)))
            ->merge($user->comments()->where('is_hidden', true)->get()->map(fn ($item) => $this->item('comment', 'Bình luận', $item)))
            ->merge($user->sentMessages()->where('is_hidden', true)->get()->map(fn ($item) => $this->item('message', 'Tin nhắn riêng', $item)))
            ->filter(fn (array $item) => $item['moderation_log'] !== null)
            ->sortByDesc(fn (array $item) => $item['item']->updated_at)
            ->values();

        $appeals = $user->moderationAppeals()->latest()->paginate(15);

        return view('appeals.index', compact('items', 'appeals'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'in:question,answer,comment,message'],
            'id' => ['required', 'integer'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $target = Forum::resolve($data['type'], $data['id']);
        abort_unless($this->ownerId($target) === $request->user()->id, 403);
        abort_unless((bool) $target->getAttribute('is_hidden'), 404);

        $moderationLog = $this->latestOpenModerationLog($target);
        abort_unless($moderationLog, 404);

        $appeal = DB::transaction(function () use ($request, $data, $target, $moderationLog) {
            $lockedTarget = $target::query()->lockForUpdate()->findOrFail($target->getKey());
            $currentModerationLog = $this->latestOpenModerationLog($lockedTarget);
            if (! $currentModerationLog || $currentModerationLog->id !== $moderationLog->id) {
                return null;
            }

            if (ModerationAppeal::where('user_id', $request->user()->id)
                ->where('appealable_type', $lockedTarget::class)
                ->where('appealable_id', $lockedTarget->getKey())
                ->where('status', 'pending')
                ->exists()) {
                return null;
            }

            return ModerationAppeal::create([
                'user_id' => $request->user()->id,
                'moderation_log_id' => $currentModerationLog->id,
                'appealable_type' => $lockedTarget::class,
                'appealable_id' => $lockedTarget->getKey(),
                'reason' => $data['reason'],
            ]);
        });

        if (! $appeal) {
            return back()->withErrors(['appeal' => 'Nội dung này đã có khiếu nại đang chờ xử lý.']);
        }

        return back()->with('status', 'Đã gửi khiếu nại. Kiểm duyệt viên khác sẽ xem xét.');
    }

    private function item(string $type, string $label, Question|Answer|Comment|DirectMessage $target): array
    {
        return [
            'type' => $type,
            'label' => $label,
            'item' => $target,
            'text' => $target instanceof Question ? $target->title : $target->body,
            'moderation_log' => $this->latestOpenModerationLog($target),
            'appeal' => ModerationAppeal::where('user_id', auth()->id())
                ->where('appealable_type', $target::class)
                ->where('appealable_id', $target->getKey())
                ->latest()
                ->first(),
        ];
    }

    private function ownerId(Question|Answer|Comment|DirectMessage $target): int
    {
        return $target instanceof DirectMessage ? (int) $target->sender_id : (int) $target->user_id;
    }

    private function latestOpenModerationLog(Question|Answer|Comment|DirectMessage $target)
    {
        $hidden = $target->getAttribute('is_hidden');
        if (! $hidden) {
            return null;
        }

        $hideLog = $target->morphMany(\App\Models\AuditLog::class, 'target')
            ->where('action', 'moderation.hidden')
            ->latest('id')
            ->first();

        if (! $hideLog) {
            return null;
        }

        $restored = $target->morphMany(\App\Models\AuditLog::class, 'target')
            ->where('action', 'moderation.restored')
            ->where('id', '>', $hideLog->id)
            ->exists();

        return $restored ? null : $hideLog;
    }
}
