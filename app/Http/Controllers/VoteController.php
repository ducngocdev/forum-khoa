<?php
namespace App\Http\Controllers;

use App\Models\Vote;
use App\Services\VoteService;
use App\Support\Forum;
use Illuminate\Http\Request;

class VoteController extends Controller
{
    public function store(Request $r)
    {
        $d = $r->validate(['type' => 'required|in:question,answer', 'id' => 'required|integer', 'value' => 'required|in:1,-1']);
        try {
            $target = Forum::resolve($d['type'], $d['id']);
            VoteService::cast($r->user(), $target, (int) $d['value']);
        } catch (\DomainException $e) {
            if ($r->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['vote' => $e->getMessage()]);
        }

        if ($r->expectsJson()) {
            $vote = Vote::where('user_id', $r->user()->id)
                ->where('votable_type', $target::class)
                ->where('votable_id', $target->id)
                ->first();

            return response()->json([
                'score' => (int) $target->fresh()->score,
                'user_vote' => $vote ? (int) $vote->value : null,
                'is_suspicious' => (bool) ($vote?->is_suspicious ?? false),
                'message' => $vote?->is_suspicious
                    ? 'Phiếu đã được ghi nhận nhưng đang chờ kiểm duyệt, chưa tính vào điểm.'
                    : null,
            ]);
        }

        return back();
    }
}
