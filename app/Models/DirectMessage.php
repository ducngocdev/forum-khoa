<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectMessage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'read_at' => 'datetime',
        'is_hidden' => 'boolean',
    ];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function user(): BelongsTo
    {
        return $this->sender();
    }

    public function scopeBetweenUsers(Builder $query, int $user1Id, int $user2Id): Builder
    {
        return $query->where(function ($query) use ($user1Id, $user2Id) {
            $query->where(function ($query) use ($user1Id, $user2Id) {
                $query->where('sender_id', $user1Id)->where('receiver_id', $user2Id);
            })->orWhere(function ($query) use ($user1Id, $user2Id) {
                $query->where('sender_id', $user2Id)->where('receiver_id', $user1Id);
            });
        });
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}
