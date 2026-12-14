<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function record(
        User $actor,
        string $action,
        ?Model $target = null,
        ?string $targetLabel = null,
        ?string $reason = null,
        array $metadata = []
    ): self {
        return self::create([
            'actor_id' => $actor->id,
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->getKey(),
            'target_label' => $targetLabel ? Str::limit($targetLabel, 180) : null,
            'reason' => $reason ? Str::limit($reason, 255) : null,
            'metadata' => $metadata ?: null,
        ]);
    }
}
