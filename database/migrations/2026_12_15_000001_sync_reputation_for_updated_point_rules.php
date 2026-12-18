<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('reputation_logs')
                ->where('action', 'vote')
                ->where('points', 10)
                ->update(['points' => 5]);

            DB::table('reputation_logs')
                ->where('action', 'vote_cancelled')
                ->where('points', -10)
                ->update(['points' => -5]);

            DB::table('reputation_logs')
                ->where('action', 'vote')
                ->where('points', -2)
                ->update(['points' => -5]);

            DB::table('reputation_logs')
                ->where('action', 'vote_cancelled')
                ->where('points', 2)
                ->update(['points' => 5]);

            DB::table('reputation_logs')
                ->where('action', 'vote_changed')
                ->whereIn('points', [7, 12])
                ->update(['points' => 10]);

            DB::table('reputation_logs')
                ->where('action', 'vote_changed')
                ->whereIn('points', [-7, -12])
                ->update(['points' => -10]);

            DB::table('reputation_logs')
                ->where('action', 'accepted')
                ->where('points', 15)
                ->update(['points' => 10]);

            DB::table('reputation_logs')
                ->where('action', 'unaccept')
                ->where('points', -15)
                ->update(['points' => -10]);

            $totals = DB::table('reputation_logs')
                ->select('user_id', DB::raw('COALESCE(SUM(points), 0) as total_points'))
                ->groupBy('user_id')
                ->pluck('total_points', 'user_id');

            DB::table('users')->select('id')->orderBy('id')->get()->each(function ($user) use ($totals) {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['reputation' => (int) ($totals[$user->id] ?? 0)]);
            });
        });
    }

    public function down(): void
    {
        // One-way data sync for updated reputation rules.
    }
};
