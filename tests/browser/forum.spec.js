import { expect, test } from '@playwright/test';

async function mockSuggestionPages(page) {
    await page.route('**/questions/search-suggestions**', async (route) => {
        const requestUrl = new URL(route.request().url());
        const currentPage = Number(requestUrl.searchParams.get('page') || 1);
        const itemsPerPage = 4;

        await route.fulfill({
            contentType: 'application/json',
            body: JSON.stringify({
                items: Array.from({ length: itemsPerPage }, (_, index) => {
                    const number = (currentPage - 1) * itemsPerPage + index + 1;
                    return {
                        title: `Question with L ${number}`,
                        excerpt: `Excerpt ${number}`,
                        url: `/questions/${number}`,
                    };
                }),
                current_page: currentPage,
                last_page: 3,
            }),
        });
    });
}

test('visitor can open the question feed and statistics page', async ({ page }) => {
    await page.goto('/questions', { waitUntil: 'domcontentloaded' });
    await expect(page.locator('body')).toContainText('Hỏi đáp');
    await expect(page.locator('[data-card-id]').first()).toBeVisible();

    await page.goto('/stats', { waitUntil: 'domcontentloaded' });
    await expect(page.getByRole('heading', { name: /Thống kê & Bảng xếp hạng học thuật/ })).toBeVisible();
});

test('desktop search submits the query and returns matching questions', async ({ page }) => {
    await page.setViewportSize({ width: 1365, height: 850 });
    await page.goto('/questions', { waitUntil: 'domcontentloaded' });

    const firstQuestion = page.locator('[data-card-id]').first();
    const title = await firstQuestion.locator('.question-feed-card__content h3').innerText();
    await page.goto('/', { waitUntil: 'domcontentloaded' });
    const search = page.locator('#home-question-search');
    await expect(search).toHaveAttribute('type', 'search');
    await expect(search).toHaveAttribute('autocomplete', 'off');
    await search.fill(title);
    await page.getByRole('button', { name: 'Tìm kiếm' }).click();

    await expect(page).toHaveURL(/q=/);
    await expect(page.locator('[data-card-id] .question-feed-card__content h3').first()).toContainText(title);
});

test('question search suggestions show four framed posts and paginate', async ({ page }) => {
    await page.setViewportSize({ width: 1365, height: 850 });
    await mockSuggestionPages(page);

    await page.goto('/questions', { waitUntil: 'domcontentloaded' });
    const search = page.locator('#question-search');
    const results = page.locator('#question-search-results');
    await search.fill('L');

    await expect(results.locator('[data-search-suggestion]:visible')).toHaveCount(4);
    await expect(results.locator('[data-search-suggestion]').first()).toContainText('Gợi ý 1');
    await expect(results.getByRole('button', { name: 'Trang 3' })).toBeVisible();
    await results.getByRole('button', { name: 'Trang 2' }).click();
    await expect(results.locator('[data-search-suggestion]:visible')).toHaveCount(4);
    await expect(results.locator('[data-search-suggestion]').first()).toContainText('Question with L 5');
});

test('home search suggestions show four framed posts and paginate', async ({ page }) => {
    await page.setViewportSize({ width: 1365, height: 850 });
    await mockSuggestionPages(page);

    await page.goto('/', { waitUntil: 'domcontentloaded' });
    const search = page.locator('#home-question-search');
    const results = page.locator('#home-question-search-results');
    await search.fill('L');

    await expect(results.locator('[data-search-suggestion]:visible')).toHaveCount(4);
    await expect(results.locator('[data-search-suggestion]').first()).toContainText('Gợi ý 1');
    await expect(results.getByRole('button', { name: 'Trang 3' })).toBeVisible();
    await results.getByRole('button', { name: 'Trang 2' }).click();
    await expect(results.locator('[data-search-suggestion]:visible')).toHaveCount(4);
    await expect(results.locator('[data-search-suggestion]').first()).toContainText('Question with L 5');
});

test('back-to-top cancels a pending scroll restoration', async ({ page }) => {
    await page.goto('/questions', { waitUntil: 'domcontentloaded' });
    await page.evaluate(() => {
        document.body.style.minHeight = '2500px';
        document.documentElement.style.scrollBehavior = 'auto';
        window.scrollTo(0, 1200);
    });
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(1200);

    await page.evaluate(() => {
        sessionStorage.setItem('forum-form-return-position', JSON.stringify({
            page: window.location.pathname + window.location.search,
            scrollY: 1200,
            expiresAt: Date.now() + 120000,
        }));
        sessionStorage.setItem('forum-question-return-position', JSON.stringify({
            href: window.location.href,
            scrollY: 1200,
        }));
        window.dispatchEvent(new Event('pageshow'));
        document.querySelector('#back-to-top').click();
    });

    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
    await expect.poll(() => page.evaluate(() => sessionStorage.getItem('forum-form-return-position'))).toBeNull();
    await expect.poll(() => page.evaluate(() => sessionStorage.getItem('forum-question-return-position'))).toBeNull();
});

test('guest can switch to registration and toggle password visibility', async ({ page }) => {
    await page.addInitScript(() => {
        const startTransition = document.startViewTransition?.bind(document);
        if (!startTransition) return;

        document.startViewTransition = (callback) => {
            const count = Number(sessionStorage.getItem('auth-transition-count') || 0);
            sessionStorage.setItem('auth-transition-count', String(count + 1));
            return startTransition(callback);
        };
    });

    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('.auth-tabs__link[href$="/register"]').click();

    await expect(page).toHaveURL(/\/register$/);
    await expect(page.locator('#name')).toBeVisible();
    await expect.poll(() => page.evaluate(() => sessionStorage.getItem('auth-transition-count'))).toBe('1');

    await expect(page.locator('.auth-yeti__hand circle')).toHaveCount(2);
    await expect(page.locator('.auth-yeti__hand path')).toHaveCount(0);
    await expect.poll(() => page.locator('.auth-yeti__hand circle').first().getAttribute('r').then(Number)).toBeGreaterThan(16);
    await expect(page.locator('.auth-yeti__hand').first()).toHaveCSS('transform', 'none');

    await page.locator('#password').focus();
    await expect.poll(() => page.locator('.auth-yeti__hand').first().evaluate((hand) => getComputedStyle(hand).transform)).not.toBe('none');

    await page.locator('[data-password-toggle]').first().click();
    await expect(page.locator('#password')).toHaveAttribute('type', 'text');
    await expect.poll(() => page.locator('.auth-yeti__hand').first().evaluate((hand) => getComputedStyle(hand).transform)).toBe('none');

    await page.locator('.auth-tabs__link[href$="/login"]').click();
    await expect(page).toHaveURL(/\/login$/);
    await expect.poll(() => page.evaluate(() => sessionStorage.getItem('auth-transition-count'))).toBe('2');

    await page.goBack();
    await expect(page).toHaveURL(/\/register$/);
    await expect.poll(() => page.evaluate(() => sessionStorage.getItem('auth-transition-count'))).toBe('3');
});

test('bookmark button toggles without navigation or a scroll jump', async ({ page }) => {
    await page.goto('/login', { waitUntil: 'domcontentloaded' });
    await page.locator('[data-auth-email]').fill('a@forum.test');
    await page.locator('[data-auth-password]').fill('password');
    await page.getByRole('button', { name: /Đăng nhập/ }).click();
    await expect(page).toHaveURL(/questions/);
    await page.goto('/questions', { waitUntil: 'domcontentloaded' });

    const form = page.locator('[data-bookmark-form]').nth(2);
    await expect(form).toBeVisible();
    await form.scrollIntoViewIfNeeded();
    const button = form.locator('button[type="submit"]');
    const wasSaved = (await button.getAttribute('aria-pressed')) === 'true';
    const startingUrl = page.url();
    const startingScrollY = await page.evaluate(() => window.scrollY);
    let mainFrameNavigations = 0;
    page.on('framenavigated', (frame) => {
        if (frame === page.mainFrame()) mainFrameNavigations += 1;
    });

    await button.click();
    await expect(button).toHaveAttribute('aria-pressed', String(!wasSaved));
    await expect(page).toHaveURL(startingUrl);
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(startingScrollY);
    expect(mainFrameNavigations).toBe(0);

    await button.click();
    await expect(button).toHaveAttribute('aria-pressed', String(wasSaved));
    await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(startingScrollY);
    expect(mainFrameNavigations).toBe(0);
});

test('signed-in student can publish a question from the composer', async ({ page }) => {
    const title = `Browser smoke question ${Date.now()}`;

    await page.goto('/login');
    await page.locator('[data-auth-email]').fill('a@forum.test');
    await page.locator('[data-auth-password]').fill('password');
    await page.getByRole('button', { name: /Đăng nhập/ }).click();
    await expect(page).toHaveURL(/questions/);

    await page.getByRole('link', { name: 'Đăng bài' }).first().click();
    await page.locator('#question-title').fill(title);
    await page.locator('#question-body').fill('Nội dung kiểm thử trình duyệt có đủ độ dài để đăng câu hỏi mới.');
    await page.getByRole('button', { name: 'Đăng bài' }).click();

    await expect(page.getByRole('heading', { name: title })).toBeVisible();
});
