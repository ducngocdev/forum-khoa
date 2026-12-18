<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('role_assigned')->default(false);
        });

        DB::table('users')
            ->where('role', '!=', 'student')
            ->update(['role_assigned' => true]);

        $assignedStudentIds = DB::table('audit_logs')
            ->where('action', 'account.role_changed')
            ->get(['target_id', 'metadata'])
            ->filter(fn ($log) => data_get(json_decode($log->metadata ?? '[]', true), 'to') === 'student')
            ->pluck('target_id')
            ->unique()
            ->all();

        if ($assignedStudentIds !== []) {
            DB::table('users')
                ->whereIn('id', $assignedStudentIds)
                ->where('role', 'student')
                ->update(['role_assigned' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role_assigned');
        });
    }
};
