<?php
namespace App\Http\Controllers;

use App\Models\{Answer, Question};
use App\Services\AcceptedAnswerService;
use App\Support\Forum;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AnswerController extends Controller
{
    public function store(Request $r, Question $question)
    {
        abort_if(Forum::isHiddenContent($question), 404);
        $d = $r->validate(['body' => 'required|string']);

        if (Forum::hasRecentDuplicate($question->answers(), $r->user()->id, 'body', $d['body'])) {
            throw ValidationException::withMessages([
                'body' => 'Bạn vừa gửi câu trả lời giống hệt nội dung này, vui lòng tránh gửi trùng lặp.',
            ]);
        }

        $answer = $question->answers()->create(['user_id' => $r->user()->id, 'body' => $d['body']]);

        if ($question->user_id !== $r->user()->id) {
            $question->user->notify(new \App\Notifications\NewAnswerNotification($answer, $question));
        }

        if ($r->expectsJson() || $r->ajax()) {
            $answer->load('user');
            return response()->json([
                'success' => true,
                'answer' => [
                    'id' => $answer->id,
                    'body' => $answer->body,
                    'rendered_body' => \Illuminate\Support\Str::markdown($answer->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
                    'score' => $answer->score ?? 0,
                    'user_id' => $answer->user->id,
                    'user_name' => $answer->user->name,
                    'user_url' => route('users.show', $answer->user),
                    'avatar_url' => $answer->user->avatar_path ? asset('storage/' . $answer->user->avatar_path) : null,
                    'avatar_letter' => mb_substr($answer->user->name, 0, 1),
                    'created_at_human' => $answer->created_at->diffForHumans(),
                ],
            ]);
        }

        return back();
    }

    public function accept(Request $r, Answer $answer)
    {
        $question = $answer->question;
        abort_unless($question->user_id === $r->user()->id, 403);
        abort_if(Forum::isHiddenContent($answer), 404);

        AcceptedAnswerService::toggle($question, $answer);

        if ($r->expectsJson()) {
            $acceptedAnswerId = $question->fresh()->accepted_answer_id;
            return response()->json([
                'accepted_answer_id' => $acceptedAnswerId ? (int) $acceptedAnswerId : null,
            ]);
        }

        return back();
    }

    public function update(Request $r, Answer $answer)
    {
        abort_unless($answer->user_id === $r->user()->id || $r->user()->isModerator(), 403);
        abort_if(Forum::isHiddenContent($answer), 404);

        $d = $r->validate(['body' => 'required|string']);
        $answer->update(['body' => $d['body']]);

        if ($r->expectsJson() || $r->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật câu trả lời.',
                'body' => $answer->body,
                'rendered_body' => \Illuminate\Support\Str::markdown($answer->body, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
            ]);
        }

        return back()->with('status', 'Đã cập nhật câu trả lời thành công.');
    }

    public function destroy(Request $r, Answer $answer)
    {
        abort_unless($answer->user_id === $r->user()->id || $r->user()->isModerator(), 403);
        abort_if(Forum::isHiddenContent($answer), 404);
        AcceptedAnswerService::clearForAnswer($answer);
        $answer->update(['is_hidden' => true]);
        return back()->with('status', 'Đã thu hồi câu trả lời.');
    }
}
