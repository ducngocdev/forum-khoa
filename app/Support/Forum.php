<?php
namespace App\Support;

use App\Models\{Answer, Book, Comment, DirectMessage, Question};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Forum
{
    const TYPES = [
        'question' => Question::class,
        'answer' => Answer::class,
        'comment' => Comment::class,
        'message' => DirectMessage::class,
        'book' => Book::class,
    ];

    public static function resolve(string $type, int $id)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        return self::TYPES[$type]::findOrFail($id);
    }

    public static function typeFor(Model $content): string
    {
        foreach (self::TYPES as $type => $modelClass) {
            if ($content instanceof $modelClass) {
                return $type;
            }
        }

        abort(404);
    }

    public static function contentUrl(Question|Answer|Comment|DirectMessage|Book $content): string
    {
        if ($content instanceof Question) {
            return route('questions.show', $content);
        }

        if ($content instanceof Answer) {
            return route('questions.show', $content->question_id) . '#answer-' . $content->id;
        }

        if ($content instanceof Comment) {
            $parent = $content->commentable;
            $questionId = $parent instanceof Question ? $parent->id : ($parent instanceof Answer ? $parent->question_id : null);

            return $questionId
                ? route('questions.show', $questionId) . '#comment-' . $content->id
                : route('notifications.index');
        }

        if ($content instanceof DirectMessage) {
            return route('chat.conversations');
        }

        return route('books.index') . '#book-' . $content->id;
    }

    public static function isHiddenContent(Model $content): bool
    {
        if ($content->getAttribute('is_hidden')) {
            return true;
        }

        if ($content instanceof Answer) {
            return (bool) $content->question?->is_hidden;
        }

        if ($content instanceof Comment) {
            $parent = $content->commentable;

            return $parent ? self::isHiddenContent($parent) : true;
        }

        return false;
    }

    /**
     * Fetch top active (non-banned) contributors with avatar paths from v_top_contributors.
     */
    public static function topContributors(int $limit = 5): Collection
    {
        return DB::table('v_top_contributors')
            ->leftJoin('users as contributor', 'contributor.id', '=', 'v_top_contributors.id')
            ->select('v_top_contributors.*', 'contributor.avatar_path')
            ->where('contributor.is_banned', false)
            ->orderByDesc('v_top_contributors.reputation')
            ->limit($limit)
            ->get();
    }

    /**
     * Check whether the given user already submitted identical visible content within $minutes.
     */
    public static function hasRecentDuplicate(Builder|Relation $query, int $userId, string $column, string $value, int $minutes = 5): bool
    {
        $normalized = mb_strtolower(trim($value));

        return $query
            ->where('user_id', $userId)
            ->where('is_hidden', false)
            ->where('created_at', '>=', now()->subMinutes($minutes))
            ->get([$column])
            ->contains(fn ($row) => mb_strtolower(trim((string) $row->{$column})) === $normalized);
    }
}
