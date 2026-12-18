<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_top_contributors');

        $viewPrefix = DB::getDriverName() === 'mysql' ? 'CREATE OR REPLACE VIEW' : 'CREATE VIEW';
        DB::statement("$viewPrefix v_top_contributors AS
            SELECT u.id, u.name, u.reputation,
                   CASE WHEN u.reputation > 0 THEN u.reputation ELSE 0 END AS display_reputation,
                   COUNT(DISTINCT q.id) AS questions,
                   COUNT(DISTINCT a.id) AS answers,
                   COUNT(DISTINCT aq.id) AS accepted
            FROM users u
            LEFT JOIN questions q ON q.user_id = u.id AND q.is_hidden = 0
            LEFT JOIN answers a ON a.user_id = u.id AND a.is_hidden = 0
            LEFT JOIN questions aq ON aq.id = a.question_id AND aq.accepted_answer_id = a.id AND aq.is_hidden = 0
            GROUP BY u.id, u.name, u.reputation");
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_top_contributors');

        $viewPrefix = DB::getDriverName() === 'mysql' ? 'CREATE OR REPLACE VIEW' : 'CREATE VIEW';
        DB::statement("$viewPrefix v_top_contributors AS
            SELECT u.id, u.name, u.reputation,
                   CASE WHEN u.reputation > 0 THEN u.reputation ELSE 0 END AS display_reputation,
                   COUNT(DISTINCT q.id) AS questions,
                   COUNT(DISTINCT a.id) AS answers,
                   COUNT(DISTINCT CASE WHEN q.accepted_answer_id = a.id THEN a.id END) AS accepted
            FROM users u
            LEFT JOIN questions q ON q.user_id = u.id AND q.is_hidden = 0
            LEFT JOIN answers a ON a.user_id = u.id AND a.is_hidden = 0
            GROUP BY u.id, u.name, u.reputation");
    }
};
