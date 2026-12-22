import fs from 'node:fs';
import path from 'node:path';
import { DatabaseSync } from 'node:sqlite';

const sql = fs.readFileSync('database/forum_khoa.sql', 'utf8');
const db = new DatabaseSync('database/database.sqlite');

db.exec('PRAGMA foreign_keys = OFF');

for (const match of sql.matchAll(/CREATE TABLE `([^`]+)` \((.*?)\) ENGINE=/gis)) {
  const table = match[1];
  const body = match[2];
  const columns = [];

  for (const rawLine of body.split('\n')) {
    let line = rawLine.trim().replace(/,$/, '').trim();
    if (!line) continue;

    if (/^(PRIMARY KEY|UNIQUE KEY|KEY)\b/i.test(line)) {
      if (/^PRIMARY KEY\b/i.test(line)) {
        columns.push(line.replace(/`([^`]+)`/g, '$1'));
      }
      continue;
    }
    if (/^CONSTRAINT\b/i.test(line)) continue;

    const column = line.match(/^`([^`]+)`\s+(.+)$/);
    if (!column) continue;

    let type = column[2];
    type = type.replace(/\b(bigint|int|smallint|tinyint)(?:\([^)]+\))?\s+unsigned\b/gi, 'INTEGER');
    type = type.replace(/\b(bigint|int|smallint|tinyint)(?:\([^)]+\))?\b/gi, 'INTEGER');
    type = type.replace(/\b(?:var)?char\([0-9]+\)/gi, 'TEXT');
    type = type.replace(/\b(?:tiny|medium|long)?text\b/gi, 'TEXT');
    type = type.replace(/\b(?:timestamp|datetime|date|time)\b/gi, 'TEXT');
    type = type.replace(/\bjson\b/gi, 'TEXT');
    type = type.replace(/\bdouble(?:\([^)]+\))?\b/gi, 'REAL');
    type = type.replace(/\bdecimal(?:\([^)]+\))?\b/gi, 'TEXT');
    type = type.replace(/\s*CHARACTER SET\s+\w+/gi, '');
    type = type.replace(/\s*COLLATE\s+\w+/gi, '');
    type = type.replace(/\s*AUTO_INCREMENT\b/gi, '');
    type = type.replace(/\s*ON UPDATE\s+[^ ]+/gi, '');

    columns.push(`"${column[1].replace(/"/g, '""')}" ${type.trim()}`);
  }

  db.exec(`DROP TABLE IF EXISTS "${table.replace(/"/g, '""')}"`);
  db.exec(`CREATE TABLE "${table.replace(/"/g, '""')}" (${columns.join(', ')})`);
}

const skipped = new Set(['migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'sessions']);

db.exec('BEGIN');
for (const line of sql.split('\n')) {
  const match = line.trim().match(/^INSERT INTO `([^`]+)`/i);
  if (!match || skipped.has(match[1])) continue;

  const table = match[1];
  const prefixEnd = line.trim().match(/^INSERT INTO `[^`]+`/i)[0].length;
  let statement = line.trim().slice(prefixEnd).replace(/^/, `INSERT INTO "${table}"`);
  statement = statement
    .replace(/\\'/g, "''")
    .replace(/\\\\/g, '\\')
    .replace(/\\n/g, '\n')
    .replace(/\\r/g, '\r');

  db.exec(statement);
}

db.exec('CREATE TABLE IF NOT EXISTS "migrations" ("id" integer primary key, "migration" varchar(255), "batch" integer)');
const migrationCount = db.prepare('SELECT COUNT(*) AS count FROM migrations').get().count;
if (migrationCount === 0) {
  const names = fs.readdirSync('database/migrations')
    .filter((name) => name.endsWith('.php'))
    .map((name) => path.basename(name, '.php'));
  const insert = db.prepare('INSERT INTO migrations (migration, batch) VALUES (?, 1)');
  for (const name of names) insert.run(name);
}

db.exec(`CREATE VIEW IF NOT EXISTS v_subject_stats AS
  SELECT s.id, s.code, s.name,
    COUNT(q.id) AS total_questions,
    COALESCE(SUM(CASE WHEN q.accepted_answer_id IS NOT NULL THEN 1 ELSE 0 END), 0) AS answered_questions,
    COALESCE(SUM(CASE WHEN q.accepted_answer_id IS NULL THEN 1 ELSE 0 END), 0) AS unanswered_questions
  FROM subjects s
  LEFT JOIN questions q ON q.subject_id = s.id AND q.is_hidden = 0
  GROUP BY s.id, s.code, s.name`);

db.exec(`CREATE VIEW IF NOT EXISTS v_top_contributors AS
  SELECT u.id, u.name, u.reputation,
    CASE WHEN u.reputation > 0 THEN u.reputation ELSE 0 END AS display_reputation,
    COUNT(DISTINCT q.id) AS questions,
    COUNT(DISTINCT a.id) AS answers,
    COUNT(DISTINCT aq.id) AS accepted
  FROM users u
  LEFT JOIN questions q ON q.user_id = u.id AND q.is_hidden = 0
  LEFT JOIN answers a ON a.user_id = u.id AND a.is_hidden = 0
  LEFT JOIN questions aq ON aq.id = a.question_id AND aq.accepted_answer_id = a.id AND aq.is_hidden = 0
  GROUP BY u.id, u.name, u.reputation`);

db.exec('COMMIT');

const users = db.prepare("SELECT COUNT(*) AS count FROM sqlite_master WHERE type = 'table' AND name = 'users'").get();
const answerCount = users.count
  ? db.prepare('SELECT COUNT(*) AS count FROM answers').get().count
  : 0;

console.log(`Imported SQLite database; answers=${answerCount}`);
db.close();
