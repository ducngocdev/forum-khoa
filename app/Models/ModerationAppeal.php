<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ModerationAppeal extends Model
{
    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function handledBy()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function moderationLog()
    {
        return $this->belongsTo(AuditLog::class, 'moderation_log_id');
    }

    public function appealable()
    {
        return $this->morphTo();
    }
}
