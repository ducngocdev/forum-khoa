<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Tag;
use App\Support\Forum;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $totalQuestions = Question::where('is_hidden', false)->count();
        $answeredQuestions = Question::where('is_hidden', false)
            ->where('post_type', 'question')
            ->whereNotNull('accepted_answer_id')
            ->count();
        $totalMembers = DB::table('users')->where('is_banned', false)->count();

        $subjects = DB::table('v_subject_stats')->orderByDesc('total_questions')->get();

        $latestQuestions = Question::with(['user', 'subject', 'tags', 'media'])
            ->withCount([
                'answers',
                'comments',
            ])
            ->where('is_hidden', false)
            ->when(auth()->check(), fn ($query) => $query
                ->with(['votes' => fn ($votes) => $votes->where('user_id', auth()->id())])
                ->withExists([
                    'bookmarks as is_saved' => fn ($bookmarks) => $bookmarks->where('user_id', auth()->id()),
                ]))
            ->latest()
            ->limit(6)
            ->get();

        $topContributors = Forum::topContributors(5);
        $popularTags = Tag::withCount('questions')->orderByDesc('questions_count')->limit(12)->get();

        return view('home', compact(
            'totalQuestions',
            'answeredQuestions',
            'totalMembers',
            'subjects',
            'latestQuestions',
            'topContributors',
            'popularTags'
        ));
    }
}
