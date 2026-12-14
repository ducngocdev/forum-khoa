<?php

use App\Models\{Answer, Question};
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $questionClass = Question::class;
        $answerClass = Answer::class;

        $questionScores = DB::table('votes')
            ->selectRaw('votable_id, COALESCE(SUM(value), 0) as total_score')
            ->where('votable_type', $questionClass)
            ->groupBy('votable_id')
            ->pluck('total_score', 'votable_id');

        DB::table('questions')->update(['score' => 0]);
        foreach ($questionScores as $id => $score) {
            DB::table('questions')->where('id', $id)->update(['score' => (int) $score]);
        }

        $answerScores = DB::table('votes')
            ->selectRaw('votable_id, COALESCE(SUM(value), 0) as total_score')
            ->where('votable_type', $answerClass)
            ->groupBy('votable_id')
            ->pluck('total_score', 'votable_id');

        DB::table('answers')->update(['score' => 0]);
        foreach ($answerScores as $id => $score) {
            DB::table('answers')->where('id', $id)->update(['score' => (int) $score]);
        }
    }

    public function down(): void
    {
        // Score synchronization is non-destructive and does not need rollback.
    }
};
