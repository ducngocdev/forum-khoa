<?php

namespace App\Services;

use App\Models\{Answer, Question, User};
use App\Notifications\ForumActivityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcceptedAnswerService
{
    public static function toggle(Question $question, Answer $answer): void
    {
        DB::transaction(function () use ($question, $answer) {
            $question = Question::whereKey($question->id)->lockForUpdate()->firstOrFail();
            $previous = $question->acceptedAnswer()->first();
            $asker = $question->user;

            if ($previous?->is($answer)) {
                $question->update(['accepted_answer_id' => null, 'accepted_at' => null]);
                self::revoke($previous, $asker, $question);
                return;
            }

            if ($previous) {
                self::revoke($previous, $asker, $question);
            }

            $question->update(['accepted_answer_id' => $answer->id, 'accepted_at' => now()]);
            if ($answer->user_id !== $asker->id) {
                ReputationService::give($answer->user, 15, 'accepted', $answer);
                ReputationService::give($asker, 2, 'accept', $answer);
                $answer->user->notify(new \App\Notifications\AcceptedAnswerNotification($answer, $question));
            }
        });
    }

    public static function clearForAnswer(Answer $answer, bool $notify = true): void
    {
        DB::transaction(function () use ($answer, $notify) {
            $question = Question::whereKey($answer->question_id)->lockForUpdate()->first();
            if (! $question || $question->accepted_answer_id !== $answer->id) {
                return;
            }

            $question->update(['accepted_answer_id' => null, 'accepted_at' => null]);
            self::revoke($answer, $question->user, $question, $notify);
        });
    }

    public static function restoreFromModeration(Question $question, Answer $answer, ?string $acceptedAt): bool
    {
        return DB::transaction(function () use ($question, $answer, $acceptedAt) {
            $question = Question::whereKey($question->id)->lockForUpdate()->firstOrFail();
            $answer = Answer::whereKey($answer->id)->lockForUpdate()->firstOrFail();

            if ($question->accepted_answer_id !== null
                || $answer->question_id !== $question->id
                || $answer->is_hidden) {
                return false;
            }

            $question->update([
                'accepted_answer_id' => $answer->id,
                'accepted_at' => $acceptedAt ?? now(),
            ]);

            if ($answer->user_id !== $question->user_id) {
                ReputationService::give($answer->user, 15, 'accepted', $answer);
                ReputationService::give($question->user, 2, 'accept', $answer);
                $answer->user->notify(new \App\Notifications\AcceptedAnswerNotification($answer, $question));
            }

            return true;
        });
    }

    public static function clearForUser(User $user): void
    {
        Answer::where('user_id', $user->id)
            ->whereIn('id', Question::select('accepted_answer_id')->whereNotNull('accepted_answer_id'))
            ->with('question.user')
            ->get()
            ->each(fn (Answer $answer) => self::clearForAnswer($answer, false));

        Question::where('user_id', $user->id)
            ->whereNotNull('accepted_answer_id')
            ->with('acceptedAnswer')
            ->get()
            ->each(function (Question $question) {
                if ($question->acceptedAnswer) {
                    self::clearForAnswer($question->acceptedAnswer, false);
                }
            });
    }

    private static function revoke(Answer $answer, User $asker, ?Question $question = null, bool $notify = true): void
    {
        if ($answer->user_id === $asker->id) {
            return;
        }

        ReputationService::give($answer->user, -15, 'unaccept', $answer);
        ReputationService::give($asker, -2, 'unaccept', $answer);

        if ($notify && $question) {
            $title = Str::limit($question->title, 45);
            $answer->user->notify(new ForumActivityNotification(
                'reputation_deducted',
                'Câu trả lời bị bỏ chấp nhận (−15 điểm)',
                "Câu trả lời của bạn cho \"{$title}\" không còn được đánh dấu là đáp án chuẩn.",
                route('questions.show', $question) . '#answer-' . $answer->id
            ));
        }
    }
}
