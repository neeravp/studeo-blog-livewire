import { expect, test } from '@playwright/test';

async function assertZeroOverflowAndErrors(page, url) {
    const errors = [];

    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });

    const response = await page.goto(url);
    expect(response?.status()).toBe(200);

    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(overflow).toBe(false);
    expect(errors).toEqual([]);
}

test('index sorts, paginates, hides draft/scheduled/disabled/pending content, and stays responsive on desktop and mobile', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/blog');

    await expect(page.locator('h1')).toContainText('Editorial Articles');
    await expect(page.locator('[data-blog-categories]')).toContainText('Announcements');
    await expect(page.locator('[data-blog-categories]')).not.toContainText('Hidden Category');
    await expect(page.locator('body')).not.toContainText('Unpublished Draft Post');
    await expect(page.locator('body')).not.toContainText('Future Scheduled Post');
    await expect(page.locator('body')).not.toContainText('Disabled Hidden Post');
    await expect(page.locator('body')).not.toContainText('Pending Moderation Post');
    await expect(page.locator('body')).not.toContainText('Post In Hidden Category');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'index, follow');

    await page.locator('[data-blog-sort="most_commented"]').click();
    await expect(page).toHaveURL(/sort=most_commented/);
    await expect(page.locator('[data-blog-post-card]').nth(1)).toContainText('Most Discussed Migration Notes');

    await page.locator('[data-blog-sort="popular"]').click();
    await expect(page).toHaveURL(/sort=popular/);
    await expect(page.locator('[data-blog-post-card]').nth(1)).toContainText('QuantumIndexer architecture for fast discovery');

    await page.locator('[data-blog-filters-reset]').click();
    await expect(page).toHaveURL(/\/blog$/);
    await expect(page.locator('[data-blog-pagination]')).toBeVisible();

    await page.locator('[data-blog-pagination] a', { hasText: '2' }).first().click();
    await expect(page).toHaveURL(/page=2/);

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/blog');
});

test('category and tag screens handle navigation, 301 retired slug redirects, and disabled 404s', async ({ page, request }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/blog/categories/engineering');
    await expect(page.locator('h1')).toContainText('Engineering');
    await expect(page.locator('[data-blog-post-card]').first()).toContainText('QuantumIndexer');

    const redirectCategory = await request.get('/blog/categories/old-engineering', { maxRedirects: 0 });
    expect(redirectCategory.status()).toBe(301);
    expect(redirectCategory.headers().location).toContain('/blog/categories/engineering');

    const disabledCategory = await request.get('/blog/categories/hidden-category', { maxRedirects: 0 });
    expect(disabledCategory.status()).toBe(404);

    const disabledRedirect = await request.get('/blog/categories/old-hidden', { maxRedirects: 0 });
    expect(disabledRedirect.status()).toBe(404);

    await assertZeroOverflowAndErrors(page, '/blog/tags/laravel');
    await expect(page.locator('h1')).toContainText('Laravel');

    const redirectTag = await request.get('/blog/tags/old-laravel', { maxRedirects: 0 });
    expect(redirectTag.status()).toBe(301);
    expect(redirectTag.headers().location).toContain('/blog/tags/laravel');

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/blog/categories/engineering');
    await assertZeroOverflowAndErrors(page, '/blog/tags/laravel');
});

test('search screen handles blank queries, keyword matching, and strict noindex nofollow without json-ld', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/blog/search');
    await expect(page.locator('[data-blog-empty]')).toBeVisible();
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('script[type="application/ld+json"]')).toHaveCount(0);

    await page.locator('[data-blog-search-form] input[name="q"]').fill('QuantumIndexer');
    await page.locator('[data-blog-search-form] input[name="q"]').press('Enter');

    await expect(page).toHaveURL(/\/blog\/search\?q=QuantumIndexer/);
    await expect(page.locator('[data-blog-post-card]')).toHaveCount(1);
    await expect(page.locator('[data-blog-post-card]').first()).toContainText('QuantumIndexer architecture for fast discovery');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('script[type="application/ld+json"]')).toHaveCount(0);

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/blog/search?q=QuantumIndexer');
});

test('leaderboard renders striped tables, switches periods cleanly, and gates my reputation behind authentication', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/blog/leaderboard?tab=reputation');

    await expect(page.locator('[data-blog-leaderboard-table]')).toBeVisible();
    await expect(page.locator('[data-blog-leaderboard-tab="reputation"]')).toHaveCount(0);
    await expect(page.locator('[data-blog-reputation-entry]')).toHaveCount(0);
    await expect(page.locator('[data-blog-leaderboard-row]').first()).toContainText('Linus Torvalds');

    await page.locator('[data-blog-leaderboard-period="week"]').click();
    await expect(page).toHaveURL(/period=week/);
    await expect(page.locator('[data-blog-leaderboard-row]').first()).toContainText('Ada Lovelace');
    await expect(page.locator('body')).not.toContainText('Linus Torvalds');

    await page.goto('/_harness/login/user-ada');
    await assertZeroOverflowAndErrors(page, '/blog/leaderboard');

    await expect(page.locator('[data-blog-leaderboard-tab="reputation"]')).toBeVisible();
    await page.locator('[data-blog-leaderboard-tab="reputation"]').click();
    await expect(page).toHaveURL(/tab=reputation/);
    await expect(page.locator('[data-blog-reputation-table]')).toBeVisible();
    await expect(page.locator('[data-blog-reputation-entry]')).toHaveCount(2);
    await expect(page.locator('body')).not.toContainText('@example.com');

    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/blog/leaderboard?tab=reputation');
    await page.goto('/_harness/logout');
});
