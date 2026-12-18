import { expect, test } from '@playwright/test';
import { randomUUID } from 'node:crypto';

function assertStagingConfiguration() {
    const required = ['E2E_BASE_URL', 'E2E_USER_EMAIL', 'E2E_USER_PASSWORD'];
    const missing = required.filter((name) => !process.env[name]);

    if (missing.length) {
        throw new Error(`Missing staging test environment variables: ${missing.join(', ')}`);
    }

    if (process.env.E2E_TARGET_ENV !== 'staging' || process.env.E2E_ALLOW_STAGING_WRITE !== 'true') {
        throw new Error('Set E2E_TARGET_ENV=staging and E2E_ALLOW_STAGING_WRITE=true to permit test data creation.');
    }

    const url = new URL(process.env.E2E_BASE_URL);
    if (url.protocol !== 'https:' && !['localhost', '127.0.0.1', '::1'].includes(url.hostname)) {
        throw new Error('Staging credentials may only be sent over HTTPS (except to localhost).');
    }
}

test.beforeEach(() => {
    assertStagingConfiguration();
});

test('signed-in user can publish and reload a text-only post', async ({ page }) => {
    const title = `E2E text-only ${randomUUID()}`;
    const body = `Staging persistence check ${randomUUID()}. This post intentionally has no attachment.`;
    let createdPostUrl;

    try {
        await page.goto('/login');
        await page.locator('[data-auth-email]').fill(process.env.E2E_USER_EMAIL);
        await page.locator('[data-auth-password]').fill(process.env.E2E_USER_PASSWORD);
        await page.getByRole('button', { name: /Đăng nhập/ }).click();
        await expect(page).toHaveURL(/questions/);

        await page.getByRole('link', { name: 'Đăng bài' }).first().click();
        await expect(page).toHaveURL(/\/questions\/create$/);
        await page.locator('input[name="post_type"][value="question"]').check();
        await page.locator('#question-title').fill(title);
        await page.locator('#question-body').fill(body);
        await expect.poll(() => page.locator('#question-attachments').evaluate((input) => input.files.length)).toBe(0);
        await page.getByRole('button', { name: 'Đăng bài' }).click();

        await expect(page).toHaveURL(/\/questions\/\d+$/);
        createdPostUrl = page.url();
        await expect(page.getByRole('heading', { name: title, exact: true })).toBeVisible();
        await expect(page.locator('body')).toContainText(body);
        await expect(page.locator('video')).toHaveCount(0);

        await page.reload();
        await expect(page.getByRole('heading', { name: title, exact: true })).toBeVisible();
        await expect(page.locator('body')).toContainText(body);
        await expect(page.locator('video')).toHaveCount(0);
    } finally {
        if (createdPostUrl) {
            await page.goto(createdPostUrl);
            const postId = new URL(createdPostUrl).pathname.match(/\/questions\/(\d+)$/)?.[1];
            if (!postId) {
                throw new Error('Unable to identify the created staging post for cleanup.');
            }

            const withdrawForm = page.locator(`form[action$="/questions/${postId}"]`);
            await expect(withdrawForm.getByRole('button', { name: 'Thu hồi' })).toBeVisible();
            page.once('dialog', (dialog) => dialog.accept());
            await withdrawForm.getByRole('button', { name: 'Thu hồi' }).click();
            await expect(page).toHaveURL(/\/questions(?:\?.*)?$/);
            await expect(page.locator('body')).toContainText('Đã thu hồi bài viết.');
        }
    }
});
