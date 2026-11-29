<?php

namespace App\Http\Controllers;

use App\Models\Answer;
use App\Models\Question;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BookmarkController extends Controller
{
    public function storeQuestion(Request $request, Question $question): RedirectResponse
    {
        abort_if($question->is_hidden, 404);

        $request->user()->savedItems()->firstOrCreate(['question_id' => $question->id]);

        return back()->with('bookmark-message', 'Đã lưu bài đăng.');
    }

    public function destroyQuestion(Request $request, Question $question): RedirectResponse
    {
        $request->user()->savedItems()->where('question_id', $question->id)->delete();

        return back()->with('bookmark-message', 'Đã bỏ lưu bài đăng.');
    }

    public function storeAnswer(Request $request, Answer $answer): RedirectResponse
    {
        abort_if($answer->is_hidden || $answer->question->is_hidden, 404);

        $request->user()->savedItems()->firstOrCreate(['answer_id' => $answer->id]);

        return back()->with('bookmark-message', 'Đã lưu câu trả lời.');
    }

    public function destroyAnswer(Request $request, Answer $answer): RedirectResponse
    {
        $request->user()->savedItems()->where('answer_id', $answer->id)->delete();

        return back()->with('bookmark-message', 'Đã bỏ lưu câu trả lời.');
    }
}
