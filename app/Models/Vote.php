<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_suspicious' => 'boolean',
            'suspicion_reasons' => 'array',
        ];
    }

    public function user() { return $this->belongsTo(User::class); }
    public function votable() { return $this->morphTo(); }
}
