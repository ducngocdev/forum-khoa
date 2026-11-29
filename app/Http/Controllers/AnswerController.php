<?php
namespace App\Http\Controllers;

use App\Models\{Answer, Question};
use App\Services\AcceptedAnswerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnswerController extends Controller
{
    public function store(Request $r, Question $question)
    {
        abort_if($question->is_hidden, 404);
        $d = $r->validate(['body' => 'required|string|min:10']);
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
        abort_if($question->is_hidden || $answer->is_hidden, 404);

        AcceptedAnswerService::toggle($question, $answer);
        return back();
    }

    public function update(Request $r, Answer $answer)
    {
        abort_unless($answer->user_id === $r->user()->id || $r->user()->isModerator(), 403);
        abort_if($answer->is_hidden, 404);

        $d = $r->validate(['body' => 'required|string|min:10']);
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
        abort_unless($answer->user_id === $r->user()->id, 403);
        DB::transaction(function () use ($answer) {
            AcceptedAnswerService::clearForAnswer($answer);
            $answer->update(['is_hidden' => true]);
        });
        return back()->with('status', 'Đã thu hồi câu trả lời.');
    }
}
