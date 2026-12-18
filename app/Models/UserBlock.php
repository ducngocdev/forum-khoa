<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserBlock extends Model
{
    protected $guarded = [];

    public function blocker()
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    public function blocked()
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    public static function existsBetween(int $firstUserId, int $secondUserId): bool
    {
        return self::where(function ($query) use ($firstUserId, $secondUserId) {
            $query->where('blocker_id', $firstUserId)->where('blocked_id', $secondUserId);
        })->orWhere(function ($query) use ($firstUserId, $secondUserId) {
            $query->where('blocker_id', $secondUserId)->where('blocked_id', $firstUserId);
        })->exists();
    }
}
