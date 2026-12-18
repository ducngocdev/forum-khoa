<?php
namespace App\Services;

use App\Models\{Answer, AuditLog, Question, ReputationLog, Vote, User};
use App\Notifications\ForumActivityNotification;
use App\Support\Forum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bình chọn + chống gian lận:
 *  1. Mỗi người 1 phiếu/bài (unique trong DB); bấm lại cùng chiều = hủy phiếu.
 *  2. Không tự vote bài của mình.
 *  3. Vote xuống cần >= MIN_REP_DOWNVOTE điểm uy tín.
 *  4. Tối đa MAX_PER_HOUR phiếu/giờ.
 *  5. Vote dồn cho cùng 1 tác giả (>= RING_LIMIT phiếu/24h): vẫn ghi nhận nhưng
 *     đánh dấu nghi vấn và không ảnh hưởng điểm bài viết hoặc uy tín.
 */
class VoteService
{
    const MIN_REP_DOWNVOTE = 15;
    const MAX_PER_HOUR = 30;
    const MAX_PER_MINUTE = 8;
    const RING_LIMIT = 5;

    public static function cast(User $voter, Model $votable, int $value): void
    {
        if (! in_array($value, [1, -1], true)) {
            throw new \DomainException('Giá trị bình chọn không hợp lệ.');
        }
        if (! $votable instanceof Question && ! $votable instanceof Answer) {
            throw new \DomainException('Chỉ hỗ trợ bình chọn cho bài viết và câu trả lời.');
        }
        if (Forum::isHiddenContent($votable)) {
            throw new \DomainException('Không thể bình chọn nội dung đã bị ẩn.');
        }

        $author = $votable->user;
        if ($author->id === $voter->id) {
            throw new \DomainException('Bạn không thể bình chọn bài của chính mình.');
        }
        if ($value < 0 && $voter->reputation < self::MIN_REP_DOWNVOTE) {
            throw new \DomainException('Cần ít nhất ' . self::MIN_REP_DOWNVOTE . ' điểm uy tín để bình chọn xuống.');
        }
        $rateLimitKey = 'forum-vote:' . $voter->id;
        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_PER_HOUR)) {
            throw new \DomainException('Bạn bình chọn quá nhanh, hãy thử lại sau.');
        }
        RateLimiter::hit($rateLimitKey, 60 * 60);

        $burstLimitKey = 'forum-vote-burst:' . $voter->id;
        $rapidBurst = RateLimiter::tooManyAttempts($burstLimitKey, self::MAX_PER_MINUTE);
        RateLimiter::hit($burstLimitKey, 60);

        $result = DB::transaction(function () use ($voter, $votable, $value, $rapidBurst) {
            $votable = $votable::query()->lockForUpdate()->findOrFail($votable->getKey());
            if (Forum::isHiddenContent($votable)) {
                throw new \DomainException('Không thể bình chọn nội dung đã bị ẩn.');
            }

            $author = $votable->user;
            $key = ['user_id' => $voter->id, 'votable_type' => $votable::class, 'votable_id' => $votable->id];
            $vote = Vote::where($key)->lockForUpdate()->first();
            $oldPts = $vote && ! $vote->is_suspicious ? self::points($votable, $vote->value) : 0;

            if ($vote && $vote->value === $value) {
                $action = 'vote_cancelled';
                $vote->delete();
                $newPts = 0;
            } else {
                $action = $vote ? 'vote_changed' : 'vote';
                $reasons = $vote?->suspicion_reasons ?? [];
                if ($vote?->is_suspicious && $reasons === []) {
                    $reasons[] = 'legacy_flagged';
                }
                if ($rapidBurst) {
                    $reasons[] = 'rapid_burst';
                }
                if (self::looksLikeRing($voter, $author)) {
                    $reasons[] = 'author_concentration';
                }
                if (self::hasReciprocalVoting($voter, $author)) {
                    $reasons[] = 'reciprocal_voting';
                }
                $reasons = array_values(array_unique($reasons));
                $suspicious = $reasons !== [];
                $vote = Vote::updateOrCreate($key, [
                    'value' => $value,
                    'is_suspicious' => $suspicious,
                    'suspicion_reasons' => $suspicious ? $reasons : null,
                ]);
                $vote->touch();
                $newPts = $suspicious ? 0 : self::points($votable, $value);
            }

            self::syncScore($votable);

            $points = $newPts - $oldPts;
            if ($points === 0) {
                ReputationService::record($author, $action, 0, $votable);
            } else {
                ReputationService::give($author, $points, $action, $votable);
            }

            return ['action' => $action, 'points' => $points];
        });

        if ($result['action'] !== 'vote_cancelled' && $result['points'] !== 0) {
            self::notifyVote($author, $votable, $value, $result['points']);
        }
    }

    public static function approveSuspiciousVote(User $moderator, Vote $vote): void
    {
        DB::transaction(function () use ($moderator, $vote) {
            $vote = Vote::query()->lockForUpdate()->findOrFail($vote->id);

            if (! $vote->is_suspicious) {
                throw new \DomainException('Phiếu này đã được xử lý trước đó.');
            }

            $votable = $vote->votable;
            if (! $votable || Forum::isHiddenContent($votable)) {
                throw new \DomainException('Không thể duyệt phiếu cho nội dung đã bị ẩn hoặc xóa.');
            }

            $author = $votable->user;
            if (! $author) {
                throw new \DomainException('Không tìm thấy tác giả của nội dung.');
            }

            $vote->update([
                'is_suspicious' => false,
                'suspicion_reasons' => null,
            ]);
            self::syncScore($votable);
            ReputationService::give($author, self::points($votable, (int) $vote->value), 'vote_approved', $votable);

            AuditLog::record(
                $moderator,
                'moderation.vote_approved',
                $vote,
                'Phiếu #' . $vote->id,
                'Đã duyệt phiếu nghi vấn và tính lại điểm.',
                [
                    'voter_id' => $vote->user_id,
                    'votable_type' => $vote->votable_type,
                    'votable_id' => $vote->votable_id,
                    'value' => (int) $vote->value,
                ]
            );
        });
    }

    public static function removeSuspiciousVote(User $moderator, Vote $vote): void
    {
        DB::transaction(function () use ($moderator, $vote) {
            $vote = Vote::query()->lockForUpdate()->findOrFail($vote->id);

            if (! $vote->is_suspicious) {
                throw new \DomainException('Phiếu này đã được xử lý trước đó.');
            }

            $votable = $vote->votable;
            $metadata = [
                'voter_id' => $vote->user_id,
                'votable_type' => $vote->votable_type,
                'votable_id' => $vote->votable_id,
                'value' => (int) $vote->value,
                'suspicion_reasons' => $vote->suspicion_reasons,
            ];
            $label = 'Phiếu #' . $vote->id;

            AuditLog::record(
                $moderator,
                'moderation.vote_removed',
                $vote,
                $label,
                'Đã loại bỏ phiếu nghi vấn, không tính điểm.',
                $metadata
            );

            $vote->delete();

            if ($votable) {
                self::syncScore($votable);
            }
        });
    }

    public static function revokeReputationForContent(Model $content): int
    {
        if (! $content instanceof Question && ! $content instanceof Answer) {
            return 0;
        }

        $author = $content->user;
        if (! $author) {
            return 0;
        }

        $votePoints = (int) ReputationLog::query()
            ->where('user_id', $author->id)
            ->where('source_type', $content::class)
            ->where('source_id', $content->getKey())
            ->whereIn('action', ['vote', 'vote_changed', 'vote_cancelled', 'vote_approved'])
            ->sum('points');

        $change = -$votePoints;
        if ($change !== 0) {
            ReputationService::give($author, $change, 'content_withdrawn', $content);
        }

        return $change;
    }

    private static function notifyVote(User $author, Model $votable, int $value, int $points): void
    {
        $isAnswer = $votable instanceof Answer;
        $questionId = $isAnswer ? $votable->question_id : $votable->id;
        $url = route('questions.show', $questionId) . ($isAnswer ? '#answer-' . $votable->id : '');
        $targetLabel = $isAnswer ? 'Câu trả lời' : 'Bài viết';
        $excerpt = Str::limit(strip_tags((string) ($isAnswer ? $votable->body : $votable->title)), 45);

        if ($value < 0 && $points < 0) {
            $author->notify(new ForumActivityNotification(
                'reputation_deducted',
                "{$targetLabel} bị đánh giá giảm điểm ({$points} điểm)",
                "{$targetLabel} \"{$excerpt}\" vừa bị bình chọn xuống.",
                $url
            ));
        } elseif ($value > 0 && $points > 0) {
            $author->notify(new ForumActivityNotification(
                'reputation_up',
                "{$targetLabel} được bình chọn lên (+{$points} điểm)",
                "{$targetLabel} \"{$excerpt}\" vừa nhận được bình chọn hữu ích.",
                $url
            ));
        }
    }

    private static function points(Model $m, int $value): int
    {
        return $value > 0 ? 5 : -5;
    }

    private static function syncScore(Model $votable): void
    {
        $score = (int) Vote::where('votable_type', $votable::class)
            ->where('votable_id', $votable->getKey())
            ->where('is_suspicious', false)
            ->sum('value');

        $votable->update(['score' => $score]);
    }

    private static function looksLikeRing(User $voter, User $author): bool
    {
        $since = now()->subDay();
        $questionIds = Question::select('id')->where('user_id', $author->id);
        $answerIds = Answer::select('id')->where('user_id', $author->id);

        $n = Vote::where('user_id', $voter->id)
            ->where('updated_at', '>=', $since)
            ->where(function ($query) use ($questionIds, $answerIds) {
                $query->where(function ($query) use ($questionIds) {
                    $query->where('votable_type', Question::class)->whereIn('votable_id', $questionIds);
                })->orWhere(function ($query) use ($answerIds) {
                    $query->where('votable_type', Answer::class)->whereIn('votable_id', $answerIds);
                });
            })->count();

        return $n >= self::RING_LIMIT;
    }

    private static function hasReciprocalVoting(User $voter, User $author): bool
    {
        $since = now()->subDay();

        return self::hasRecentPositiveVoteFor($voter, $author, $since)
            && self::hasRecentPositiveVoteFor($author, $voter, $since);
    }

    private static function hasRecentPositiveVoteFor(User $voter, User $author, $since): bool
    {
        $questionIds = Question::select('id')->where('user_id', $author->id);
        $answerIds = Answer::select('id')->where('user_id', $author->id);

        return Vote::where('user_id', $voter->id)
            ->where('value', 1)
            ->where('updated_at', '>=', $since)
            ->where(function ($query) use ($questionIds, $answerIds) {
                $query->where(function ($query) use ($questionIds) {
                    $query->where('votable_type', Question::class)->whereIn('votable_id', $questionIds);
                })->orWhere(function ($query) use ($answerIds) {
                    $query->where('votable_type', Answer::class)->whereIn('votable_id', $answerIds);
                });
            })->exists();
    }
}
