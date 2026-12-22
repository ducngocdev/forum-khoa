<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->syncScores(true);
    }

    public function down(): void
    {
        $this->syncScores(false);
    }

    private function syncScores(bool $excludeSuspicious): void
    {
        foreach ([
            'questions' => App\Models\Question::class,
            'answers' => App\Models\Answer::class,
        ] as $table => $modelType) {
            DB::table($table)->update(['score' => 0]);

            $scores = DB::table('votes')
                ->select('votable_id', DB::raw('SUM(value) as score'))
                ->where('votable_type', $modelType)
                ->when($excludeSuspicious, fn ($query) => $query->where('is_suspicious', false))
                ->groupBy('votable_id')
                ->get();

            foreach ($scores as $score) {
                DB::table($table)
                    ->where('id', $score->votable_id)
                    ->update(['score' => (int) $score->score]);
            }
        }
    }
};
