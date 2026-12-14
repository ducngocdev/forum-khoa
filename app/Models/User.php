<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::deleting(function (User $user) {
            $paths = QuestionMedia::query()
                ->whereIn('question_id', $user->questions()->select('id'))
                ->pluck('path')
                ->all();
            $paths = array_merge($paths, $user->books()->whereNotNull('image_path')->pluck('image_path')->all());
            if ($user->avatar_path && str_starts_with($user->avatar_path, 'avatars/')) {
                $paths[] = $user->avatar_path;
            }
            $user->setAttribute('deletion_media_paths', $paths);
        });
        static::deleted(fn (User $user) => Storage::disk('public')->delete($user->getAttribute('deletion_media_paths') ?? []));
    }

    protected $fillable = [
        'name', 'email', 'password', 'role', 'reputation', 'is_banned',
        'avatar_path', 'academic_title', 'bio', 'class_name', 'study_year', 'academic_year', 'role_assigned',
    ];
    protected $hidden = ['password', 'remember_token'];
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_banned' => 'boolean',
            'role_assigned' => 'boolean',
        ];
    }
    public function getDisplayReputationAttribute(): int { return max(0, (int) $this->reputation); }
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isModerator(): bool { return in_array($this->role, ['moderator', 'admin']); }
    public function isTeacher(): bool { return $this->role === 'teacher'; }
    public function canPinPost(): bool { return $this->isModerator() || $this->isTeacher(); }
    public function questions() { return $this->hasMany(Question::class); }
    public function answers() { return $this->hasMany(Answer::class); }
    public function comments() { return $this->hasMany(Comment::class); }
    public function votes() { return $this->hasMany(Vote::class); }
    public function reports() { return $this->hasMany(Report::class, 'reporter_id'); }
    public function handledReports() { return $this->hasMany(Report::class, 'handled_by'); }
    public function moderationAppeals() { return $this->hasMany(ModerationAppeal::class); }
    public function reputationLogs() { return $this->hasMany(ReputationLog::class); }
    public function books() { return $this->hasMany(Book::class); }
    public function savedItems() { return $this->hasMany(Bookmark::class); }
    public function sentMessages() { return $this->hasMany(DirectMessage::class, 'sender_id'); }
    public function receivedMessages() { return $this->hasMany(DirectMessage::class, 'receiver_id'); }
    public function unreadMessagesCount(): int { return $this->receivedMessages()->whereNull('read_at')->where('is_hidden', false)->count(); }

    // Chức năng kết bạn & chặn người dùng
    public function sentFriendRequests() { return $this->hasMany(Friendship::class, 'user_id'); }
    public function receivedFriendRequests() { return $this->hasMany(Friendship::class, 'friend_id'); }

    public function hasBlocked(User|int $other): bool
    {
        $otherId = $other instanceof User ? $other->id : $other;
        return UserBlock::where('blocker_id', $this->id)->where('blocked_id', $otherId)->exists();
    }

    public function isBlockedWith(User|int $other): bool
    {
        $otherId = $other instanceof User ? $other->id : $other;
        return UserBlock::existsBetween($this->id, $otherId);
    }

    public function getFriendIds(): array
    {
        $sent = Friendship::where('user_id', $this->id)->where('status', 'accepted')->pluck('friend_id')->all();
        $received = Friendship::where('friend_id', $this->id)->where('status', 'accepted')->pluck('user_id')->all();
        return array_values(array_unique(array_merge($sent, $received)));
    }

    public function friendsQuery()
    {
        return User::whereIn('id', $this->getFriendIds());
    }

    public function friendsCount(): int
    {
        return count($this->getFriendIds());
    }

    public function pendingReceivedRequestsCount(): int
    {
        return $this->receivedFriendRequests()->where('status', 'pending')->count();
    }

    public function getFriendshipStatusWith(User|int $other): string
    {
        $otherId = $other instanceof User ? $other->id : $other;
        if ($this->id === $otherId) {
            return 'self';
        }

        $friendship = Friendship::between($this->id, $otherId)->first();
        if (!$friendship) {
            return 'none';
        }

        if ($friendship->status === 'accepted') {
            return 'friends';
        }

        if ($friendship->user_id === $this->id) {
            return 'sent_pending';
        }

        return 'received_pending';
    }

    public function isFriendWith(User|int $other): bool
    {
        return $this->getFriendshipStatusWith($other) === 'friends';
    }
}
