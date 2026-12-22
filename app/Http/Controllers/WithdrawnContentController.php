<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, Book, DirectMessage, Question};
use App\Support\Forum;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WithdrawnContentController extends Controller
{
    public function show(Request $request, string $type, int $id): View|\Illuminate\Http\RedirectResponse
    {
        $content = Forum::resolve($type, $id);
        $ownerId = $content instanceof DirectMessage ? $content->sender_id : $content->user_id;
        abort_unless($request->user()->isModerator() || (int) $ownerId === $request->user()->id, 404);

        if (! Forum::isHiddenContent($content)) {
            return redirect(Forum::contentUrl($content));
        }

        $hideLog = $content->morphMany(AuditLog::class, 'target')
            ->where('action', 'moderation.hidden')
            ->latest('id')
            ->first();
        $restoredAfterHide = $hideLog && $content->morphMany(AuditLog::class, 'target')
            ->where('action', 'moderation.restored')
            ->where('id', '>', $hideLog->id)
            ->exists();
        $withdrawalReason = $restoredAfterHide ? null : $hideLog?->reason;
        $reasonIsModeratorProvided = ! $restoredAfterHide
            && ($hideLog?->metadata['reason_source'] ?? null) === 'moderator';
        $label = match (true) {
            $content instanceof Question => 'Bài viết',
            $content instanceof Book => 'Bài đăng sách',
            $content instanceof DirectMessage => 'Tin nhắn riêng',
            default => $type === 'answer' ? 'Câu trả lời' : 'Bình luận',
        };
        $title = $content instanceof Question || $content instanceof Book
            ? $content->title
            : $label;

        return view('withdrawn.show', compact('content', 'label', 'title', 'withdrawalReason', 'reasonIsModeratorProvided', 'type'));
    }
}
