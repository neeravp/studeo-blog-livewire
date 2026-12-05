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

test('post.show renders article detail, prose, striped GFM tables, BlogPosting JSON-LD, session-deduped views, comment sorts, deep links, and share dialog', async ({ page, request, context, browser, browserName }) => {
    await page.setViewportSize({ width: 1280, height: 800 });
    await assertZeroOverflowAndErrors(page, '/blog');

    await page.locator('[data-blog-post-card][data-post-slug="dual-database-testing-architecture"] a', { hasText: 'Dual Database Testing Architecture' }).first().click();
    await expect(page).toHaveURL(/\/blog\/posts\/dual-database-testing-architecture$/);

    await expect(page.locator('h1')).toContainText('Dual Database Testing Architecture');
    await expect(page.locator('[data-blog-post-excerpt]')).toContainText('Configure PostgreSQL and MySQL test suites cleanly with isolated databases.');
    await expect(page.locator('[data-blog-reading-time]')).toContainText('min read');
    await expect(page.locator('[data-blog-post] .studeo-blog-prose u')).toContainText('isolated databases');
    await expect(page.locator('[data-blog-post] .studeo-blog-prose table tbody tr')).toHaveCount(2);

    const rowColors = await page.locator('[data-blog-post] .studeo-blog-prose table tbody tr').evaluateAll(
        (rows) => rows.map((row) => getComputedStyle(row).backgroundColor),
    );
    expect(rowColors[0]).not.toBe(rowColors[1]);

    expect(await page.evaluate(() => Boolean(window.__xss))).toBe(false);
    await expect(page.locator('body')).not.toContainText('@example.com');
    await expect(page.locator('body')).not.toContainText('Pending comment should remain hidden');

    // View count incremented on initial GET for this session, then stays stable on reload.
    const viewsText = await page.locator('[data-blog-post-views]').textContent();
    const viewsAfterInitialGet = Number.parseInt(viewsText ?? '0', 10);
    expect(viewsAfterInitialGet).toBeGreaterThanOrEqual(341);

    await page.reload();
    await expect(page.locator('[data-blog-post-views]')).toContainText(`${viewsAfterInitialGet} views`);

    // BlogPosting + BreadcrumbList JSON-LD (never QAPage) and clean canonical URL.
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'index, follow');
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/blog\/posts\/dual-database-testing-architecture$/);

    const jsonLdRaw = await page.locator('script[type="application/ld+json"]').first().textContent();
    const jsonLd = JSON.parse(jsonLdRaw ?? '{}');
    const graph = Array.isArray(jsonLd['@graph']) ? jsonLd['@graph'] : [jsonLd];
    expect(graph.some((node) => node['@type'] === 'BlogPosting')).toBe(true);
    expect(graph.some((node) => node['@type'] === 'BreadcrumbList')).toBe(true);
    expect(graph.some((node) => node['@type'] === 'QAPage')).toBe(false);

    // Default oldest order: Comment A (2 votes, oldest) -> Comment B (15 votes, middle) -> Comment C (5 votes, newest).
    const commentsByOldest = await page.locator('[data-blog-comment]').evaluateAll((els) => els.map((el) => ({
        id: el.getAttribute('data-blog-comment'),
        text: el.textContent ?? '',
    })));
    expect(commentsByOldest).toHaveLength(3);
    expect(commentsByOldest[0].text).toContain('Ensure test database names');
    expect(commentsByOldest[1].text).toContain('Run both suites sequentially');
    expect(commentsByOldest[2].text).toContain('Verify inline underline');

    // Switch to votes -> Comment B (15) -> Comment C (5) -> Comment A (2); views stay constant and canonical stays clean.
    await page.locator('[data-blog-comment-sort="votes"]').click();
    await expect(page).toHaveURL(/comment_sort=votes/);
    await expect(page.locator('[data-blog-comment]').nth(0)).toContainText('Run both suites sequentially');
    await expect(page.locator('[data-blog-comment]').nth(1)).toContainText('Verify inline underline');
    await expect(page.locator('[data-blog-comment]').nth(2)).toContainText('Ensure test database names');
    await expect(page.locator('[data-blog-post-views]')).toContainText(`${viewsAfterInitialGet} views`);
    await expect(page.locator('link[rel="canonical"]')).toHaveAttribute('href', /\/blog\/posts\/dual-database-testing-architecture$/);

    // Switch to newest -> Comment C -> Comment B -> Comment A.
    await page.locator('[data-blog-comment-sort="newest"]').click();
    await expect(page).toHaveURL(/comment_sort=newest/);
    await expect(page.locator('[data-blog-comment]').nth(0)).toContainText('Verify inline underline');
    await expect(page.locator('[data-blog-comment]').nth(1)).toContainText('Run both suites sequentially');
    await expect(page.locator('[data-blog-comment]').nth(2)).toContainText('Ensure test database names');

    // Distinct browser session increments the counter exactly once.
    const freshContext = await browser.newContext();
    const freshPage = await freshContext.newPage();
    await freshPage.goto('/blog/posts/dual-database-testing-architecture');
    await expect(freshPage.locator('[data-blog-post-views]')).toContainText(`${viewsAfterInitialGet + 1} views`);
    await freshContext.close();

    // Share dialog for post and #comment-{id} deep link.
    await page.locator('[data-blog-share-trigger="post"]').first().click();
    await expect(page.locator('[data-blog-share-dialog]')).toBeVisible();
    await expect(page.locator('[data-blog-share-url-input]')).toHaveValue(/\/blog\/posts\/dual-database-testing-architecture$/);
    await page.locator('[data-blog-share-close]').click();
    await expect(page.locator('[data-blog-share-dialog]')).toHaveCount(0);

    const commentBId = commentsByOldest[1].id;
    await page.locator(`[data-blog-share-trigger="comment-${commentBId}"]`).click();
    await expect(page.locator('[data-blog-share-dialog]')).toBeVisible();
    await expect(page.locator('[data-blog-share-url-input]')).toHaveValue(new RegExp(`#comment-${commentBId}$`));

    if (browserName === 'chromium') {
        await context.grantPermissions(['clipboard-write', 'clipboard-read']);
    }

    await page.locator('[data-blog-copy-share-url]').click();

    if (browserName === 'chromium') {
        await expect(page.locator('[data-blog-copy-share-url]')).toHaveAttribute('data-blog-copied', 'true');
        await expect(page.locator('[data-blog-copy-share-url]')).toHaveAttribute('data-blog-copy-state', 'copied');
    } else {
        await expect(page.locator('[data-blog-copy-share-url]')).toHaveAttribute('data-blog-copy-state', /^(copied|selected)$/);
    }
    await expect(page.locator('[data-blog-share-url-input]')).toHaveValue(new RegExp(`#comment-${commentBId}$`));
    await page.locator('[data-blog-share-close]').click();

    // Authenticated viewer state in a fresh context highlights active reactions and deep-link target.
    const authContext = await browser.newContext();
    const authPage = await authContext.newPage();
    await authPage.goto('/_harness/login/user-grace');
    await assertZeroOverflowAndErrors(authPage, `/blog/posts/dual-database-testing-architecture?comment=${commentBId}#comment-${commentBId}`);
    await expect(authPage.locator('[data-blog-post]')).toHaveAttribute('data-viewer-vote', 'like');
    await expect(authPage.locator('[data-blog-post]')).toHaveAttribute('data-viewer-bookmarked', 'true');
    await expect(authPage.locator(`[data-blog-comment="${commentBId}"]`)).toHaveAttribute('data-viewer-vote', 'like');
    await expect(authPage.locator(`[data-blog-comment="${commentBId}"]`)).toHaveAttribute('data-highlighted', 'true');

    // Related article navigation works live.
    await authPage.locator('[data-blog-related-posts] a').first().click();
    await expect(authPage).toHaveURL(/\/blog\/posts\//);
    await authContext.close();

    // Retired post redirect (301) and non-public/missing 404s.
    const redirectResponse = await request.get('/blog/posts/old-dual-db-testing', { maxRedirects: 0 });
    expect(redirectResponse.status()).toBe(301);
    expect(redirectResponse.headers().location).toContain('/blog/posts/dual-database-testing-architecture');

    for (const missingPath of [
        '/blog/posts/old-disabled-post',
        '/blog/posts/old-draft-post',
        '/blog/posts/unpublished-draft-post',
        '/blog/posts/future-scheduled-post',
        '/blog/posts/disabled-hidden-post',
        '/blog/posts/pending-moderation-post',
        '/blog/posts/post-in-hidden-category',
    ]) {
        const res = await request.get(missingPath, { maxRedirects: 0 });
        expect(res.status()).toBe(404);
    }

    // Mobile responsive check with zero horizontal overflow.
    await page.setViewportSize({ width: 375, height: 812 });
    await assertZeroOverflowAndErrors(page, '/blog/posts/dual-database-testing-architecture');
});
