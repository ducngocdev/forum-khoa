import { execFileSync } from 'node:child_process';
import { closeSync, openSync, mkdirSync } from 'node:fs';
import path from 'node:path';

export default function globalSetup() {
    const databasePath = path.resolve('database', 'browser-tests.sqlite');
    const environment = {
        ...process.env,
        APP_ENV: 'testing',
        DB_CONNECTION: 'sqlite',
        DB_DATABASE: databasePath,
        DB_URL: '',
        SESSION_DRIVER: 'file',
        CACHE_STORE: 'file',
        QUEUE_CONNECTION: 'sync',
        MAIL_MAILER: 'array',
    };

    mkdirSync(path.dirname(databasePath), { recursive: true });
    closeSync(openSync(databasePath, 'w'));
    execFileSync('php', ['artisan', 'config:clear'], { env: environment, stdio: 'inherit' });
    execFileSync('php', ['artisan', 'migrate:fresh', '--seed', '--force'], { env: environment, stdio: 'inherit' });
}
