<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use App\Support\Forum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function storeQuestion(Request $request, Question $question): RedirectResponse|JsonResponse
    {
        abort_if(Forum::isHiddenContent($question), 404);

        $request->user()->savedItems()->firstOrCreate(['question_id' => $question->id]);

        return $this->respond($request, true, 'Đã lưu bài đăng.');
    }

    public function destroyQuestion(Request $request, Question $question): RedirectResponse|JsonResponse
    {
        $request->user()->savedItems()->where('question_id', $question->id)->delete();

        return $this->respond($request, false, 'Đã bỏ lưu bài đăng.');
    }

    public function storeAnswer(Request $request, Answer $answer): RedirectResponse|JsonResponse
    {
        abort_if(Forum::isHiddenContent($answer), 404);

        $request->user()->savedItems()->firstOrCreate(['answer_id' => $answer->id]);

        return $this->respond($request, true, 'Đã lưu câu trả lời.');
    }

    public function destroyAnswer(Request $request, Answer $answer): RedirectResponse|JsonResponse
    {
        $request->user()->savedItems()->where('answer_id', $answer->id)->delete();

        return $this->respond($request, false, 'Đã bỏ lưu câu trả lời.');
    }

    private function respond(Request $request, bool $saved, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(compact('saved', 'message'));
        }

        return back()->with('bookmark-message', $message);
    }
}
