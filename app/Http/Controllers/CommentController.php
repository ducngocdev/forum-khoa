<?php
namespace App\Http\Controllers;

use App\Support\Forum;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CommentController extends Controller
{
    public function store(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:question,answer', 'id' => 'required|integer', 'body' => 'required|string|min:3|max:1000']);
        $target = Forum::resolve($d['type'], $d['id']);
        abort_if(Forum::isHiddenContent($target), 404);

        if (Forum::hasRecentDuplicate($target->comments(), $r->user()->id, 'body', $d['body'])) {
            throw ValidationException::withMessages([
                'body' => 'Bạn vừa gửi bình luận giống hệt nội dung này.',
            ]);
        }

        $comment = $target->comments()->create(['user_id' => $r->user()->id, 'body' => $d['body']]);
        if ($target->user_id !== $r->user()->id) {
            $target->user->notify(new \App\Notifications\NewCommentNotification($comment, $target));
        }

        if ($r->expectsJson() || $r->ajax()) {
            $comment->load('user');
            return response()->json([
                'success' => true,
                'comment' => [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'user_id' => $comment->user->id,
                    'user_name' => $comment->user->name,
                    'user_url' => route('users.show', $comment->user),
                    'avatar_url' => $comment->user->avatar_path ? asset('storage/' . $comment->user->avatar_path) : null,
                    'avatar_letter' => mb_substr($comment->user->name, 0, 1),
                    'created_at_human' => $comment->created_at->diffForHumans(),
                ],
            ]);
        }

        return back();
    }

    public function destroy(Request $r, \App\Models\Comment $comment)
    {
        abort_unless($comment->user_id === $r->user()->id || $r->user()->isModerator(), 403);
        abort_if(Forum::isHiddenContent($comment), 404);
        $comment->update(['is_hidden' => true]);
        return back()->with('status', 'Đã thu hồi bình luận.');
    }
}
