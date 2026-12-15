<?php

namespace App\Http\Controllers;

use App\Models\User;

class UserController extends Controller
{
    public function show(User $user)
    {
        $viewer = auth()->user();
        $canSeeAnonymous = $viewer && (
            $viewer->id === $user->id
            || (! $viewer->is_banned && ($viewer->isModerator() || $viewer->isTeacher()))
        );

        $logs = $user->reputationLogs()->latest()->limit(20)->get();
        $questions = $user->questions()
            ->where('is_hidden', false)
            ->when(! $canSeeAnonymous, fn ($query) => $query->where('is_anonymous', false))
            ->latest()
            ->limit(5)
            ->get();
        $answers = $user->answers()->where('is_hidden', false)->with('question')->latest()->limit(10)->get();
        $answersCount = $user->answers()->where('is_hidden', false)->count();
        $acceptedAnswersCount = $user->answers()->where('is_hidden', false)
            ->whereHas('question', fn ($query) => $query->whereColumn('questions.accepted_answer_id', 'answers.id'))
            ->count();
        $books = $user->books()->where('is_hidden', false)->latest()->limit(6)->get();
        $savedItems = collect();
        if (auth()->id() === $user->id) {
            $savedItems = $user->savedItems()
                ->where(function ($query) {
                    $query->where(function ($question) {
                        $question->whereNotNull('question_id')
                            ->whereHas('question', fn ($visible) => $visible->where('is_hidden', false));
                    })->orWhere(function ($answer) {
                        $answer->whereNotNull('answer_id')
                            ->whereHas('answer', fn ($visible) => $visible->where('is_hidden', false)
                                ->whereHas('question', fn ($question) => $question->where('is_hidden', false)));
                    });
                })
                ->with(['question.user', 'answer.question.user'])
                ->latest()
                ->get();
        }

        $friends = $user->friendsQuery()->limit(12)->get();
        $friendsCount = $user->friendsCount();
        $friendshipStatus = auth()->check() ? auth()->user()->getFriendshipStatusWith($user) : 'guest';

        return view('users.show', compact('user', 'logs', 'questions', 'answers', 'answersCount', 'acceptedAnswersCount', 'books', 'savedItems', 'friends', 'friendsCount', 'friendshipStatus'));
    }
}
