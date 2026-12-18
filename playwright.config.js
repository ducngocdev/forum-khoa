import { defineConfig } from '@playwright/test';
import path from 'node:path';

const databasePath = path.resolve('database', 'browser-tests.sqlite');
const appEnvironment = {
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

export default defineConfig({
    testDir: './tests/browser',
    fullyParallel: false,
    workers: 1,
    reporter: 'list',
    use: {
        baseURL: 'http://127.0.0.1:8173',
        browserName: 'chromium',
        headless: true,
    },
    globalSetup: './tests/browser/global-setup.js',
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8173',
        url: 'http://127.0.0.1:8173/login',
        reuseExistingServer: false,
        timeout: 120_000,
        env: appEnvironment,
    },
});
