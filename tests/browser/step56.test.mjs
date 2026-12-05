import { expect, test } from '@playwright/test';

async function visitAndAssertClean(page, url) {
    const errors = [];
    const failedAssets = [];

    const onConsole = (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    };
    const onPageError = (error) => {
        errors.push(`pageerror: ${error.message}`);
    };
    const onResponse = (response) => {
        const type = response.request().resourceType();
        if (['stylesheet', 'script', 'font', 'image'].includes(type) && response.status() >= 400) {
            failedAssets.push(`${type} ${response.status()} ${response.url()}`);
        }
    };
    const onRequestFailed = (request) => {
        const type = request.resourceType();
        if (['stylesheet', 'script', 'font', 'image'].includes(type)) {
            failedAssets.push(`${type} FAILED ${request.url()}`);
        }
    };

    page.on('console', onConsole);
    page.on('pageerror', onPageError);
    page.on('response', onResponse);
    page.on('requestfailed', onRequestFailed);

    await page.addInitScript(() => {
        window.__blogCspViolations = 0;
        document.addEventListener('securitypolicyviolation', () => {
            window.__blogCspViolations += 1;
        });
    });

    const response = await page.goto(url);
    expect(response?.status()).toBe(200);

    const cspCount = await page.evaluate(() => window.__blogCspViolations ?? 0);
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);

    page.off('console', onConsole);
    page.off('pageerror', onPageError);
    page.off('response', onResponse);
    page.off('requestfailed', onRequestFailed);

    expect(cspCount).toBe(0);
    expect(failedAssets).toEqual([]);
    expect(overflow).toBe(false);
    expect(errors).toEqual([]);
}

test('Step 5.6 renders non-sticky topic bar, CSS-variable sticky nav offset, and full-width editorial post.show with SVG icon buttons', async ({ page, context, browserName }) => {
    await page.setViewportSize({ width: 1280, height: 800 });

    // 1. Discovery pages: non-sticky topic bar visible on desktop & mobile, and sticky nav respects --blog-nav-top.
    for (const url of ['/blog', '/blog/categories/engineering', '/blog/tags/laravel']) {
        await visitAndAssertClean(page, url);
        const topicBar = page.locator('[data-blog-topic-bar]');
        await expect(topicBar).toBeVisible();
        const topicPosition = await topicBar.evaluate((el) => getComputedStyle(el).position);
        expect(topicPosition).not.toBe('sticky');
    }

    await visitAndAssertClean(page, '/blog');
    await page.addStyleTag({ content: ':root { --blog-nav-top: 64px; }' });
    const navTop = await page.locator('[data-blog-nav]').evaluate((el) => getComputedStyle(el).top);
    expect(navTop).toBe('64px');

    // 2. PostShow as authenticated reviewer (user-reviewer) -> interactive post & comment SVG icon actions + single share trigger.
    await page.goto('/_harness/login/user-reviewer');
    await visitAndAssertClean(page, '/blog/posts/dual-database-testing-architecture');

    await expect(page.locator('[data-blog-post-actions]')).toBeVisible();
    await expect(page.locator('[data-blog-share-trigger="post"]')).toHaveCount(1);

    // Ensure no cramped vertical vote rail wrapper remains.
    const hasOldRail = await page.locator('.sm\\:w-20.sm\\:shrink-0.sm\\:flex-col').count();
    expect(hasOldRail).toBe(0);

    const firstCommentId = await page.locator('[data-blog-comment]').first().getAttribute('data-blog-comment');
    expect(firstCommentId).toBeTruthy();

    for (const selector of [
        '[data-blog-post-like]',
        '[data-blog-post-dislike]',
        '[data-blog-post-bookmark]',
        '[data-blog-post-actions] [data-blog-copy]',
        '[data-blog-share-trigger="post"]',
        '[data-blog-flag-trigger="post"]',
        `[data-blog-comment-like="${firstCommentId}"]`,
        `[data-blog-comment-dislike="${firstCommentId}"]`,
        `[data-blog-comment-bookmark="${firstCommentId}"]`,
        `[data-blog-flag-trigger="comment-${firstCommentId}"]`,
        `[data-blog-comment-permalink="${firstCommentId}"]`,
        `[data-blog-comment="${firstCommentId}"] [data-blog-copy]`,
        `[data-blog-share-trigger="comment-${firstCommentId}"]`,
    ]) {
        const el = page.locator(selector);
        await expect(el).toBeVisible();
        await expect(el).toHaveAttribute('aria-label', /.+/);
        await expect(el).toHaveAttribute('data-blog-tooltip', /.+/);
        expect(await el.locator('svg').count()).toBeGreaterThanOrEqual(1);
    }

    if (browserName === 'chromium') {
        await context.grantPermissions(['clipboard-write', 'clipboard-read']);
    }

    const postCopy = page.locator('[data-blog-post-actions] [data-blog-copy]');
    await postCopy.click();

    if (browserName === 'chromium') {
        await expect(postCopy).toHaveAttribute('data-blog-copied', 'true');
        await expect(postCopy).toHaveAttribute('data-blog-copy-state', 'copied');
    } else {
        await expect(postCopy).toHaveAttribute('data-blog-copy-state', /^(copied|selected)$/);
    }

    // 3. Mobile viewport responsive check (375px).
    await page.setViewportSize({ width: 375, height: 812 });
    await visitAndAssertClean(page, '/blog');
    await expect(page.locator('[data-blog-topic-bar]')).toBeVisible();
    await visitAndAssertClean(page, '/blog/posts/dual-database-testing-architecture');
    await expect(page.locator('[data-blog-post-actions]')).toBeVisible();

    await page.goto('/_harness/logout');
});
