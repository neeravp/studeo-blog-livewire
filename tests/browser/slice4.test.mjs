import { expect, test } from '@playwright/test';

function trackErrors(page) {
    const errors = [];
    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });
    return errors;
}

async function assertZeroOverflow(page) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
    expect(overflow).toBe(false);
}

test('Slice 4 moderation, suspensions, categories.manage, tags.manage, and inline post controls', async ({ page, request, browser, browserName }) => {
    const errors = trackErrors(page);
    await page.setViewportSize({ width: 1280, height: 800 });

    // Guest guards on all three Slice 4 screens.
    await page.request.get('/_harness/logout');
    for (const authPath of ['/blog/moderation', '/blog/manage/categories', '/blog/manage/tags']) {
        const res = await request.get(authPath, { maxRedirects: 0 });
        expect(res.status()).toBe(401);
    }

    // Authenticated reader with zero mod/manage abilities gets 403 and hidden nav links.
    await page.goto('/_harness/login/user-reader');
    await page.goto('/_harness/allow-only/none');
    for (const authPath of ['/blog/moderation', '/blog/manage/categories', '/blog/manage/tags']) {
        const res = await page.request.get(authPath, { maxRedirects: 0 });
        expect(res.status()).toBe(403);
    }
    await page.goto('/blog');
    await expect(page.locator('[data-blog-nav-link="moderation"]')).toHaveCount(0);
    await expect(page.locator('[data-blog-nav-link="categories.manage"]')).toHaveCount(0);
    await expect(page.locator('[data-blog-nav-link="tags.manage"]')).toHaveCount(0);

    // UserSuspend-only actor enters moderation with strict noindex, sees ZERO leaked queue items, and suspends/unsuspends user-contrib.
    await page.goto('/_harness/allow-only/blog.user.suspend');
    await page.goto('/blog/moderation');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');
    await expect(page.locator('[data-blog-moderation-table]')).toHaveCount(0);
    await expect(page.locator('body')).not.toContainText('Pending Moderation Post');

    const suspendReason = `[${browserName}] Slice4 temporary suspension`;
    await page.locator('input[name="suspendUserId"]').fill('user-contrib');
    await page.locator('input[name="suspendReason"]').fill(suspendReason);
    await page.locator('input[name="suspendedUntil"]').fill('2030-01-15');
    await page.locator('[data-blog-suspend-submit]').click();
    await expect(page.locator('[data-blog-suspensions-table]')).toContainText(suspendReason);
    await expect(page.locator('[data-blog-suspension-row="user-contrib"]')).toHaveClass(/odd:bg-\(--blog-surface\)/);
    await expect(page.locator('[data-blog-suspension-row="user-contrib"]')).toHaveClass(/even:bg-\(--blog-surface-subtle\)\/60/);

    await page.locator('[data-blog-unsuspend-user="user-contrib"]').click();
    await expect(page.locator('[data-blog-suspension-row="user-contrib"]')).toHaveCount(0);

    // Restore full editor abilities -> nav links become visible.
    await page.goto('/_harness/login/user-editor');
    await page.goto('/_harness/allow-all');
    await page.goto('/blog');
    await expect(page.locator('[data-blog-nav-link="moderation"]')).toBeVisible();
    await expect(page.locator('[data-blog-nav-link="categories.manage"]')).toBeVisible();
    await expect(page.locator('[data-blog-nav-link="tags.manage"]')).toBeVisible();

    // Manage categories: verify disabled seeded category is visible, striped table rows, CRUD + pin + enable, then cleanup.
    await page.locator('[data-blog-nav-link="categories.manage"]').click();
    await expect(page).toHaveURL(/\/blog\/manage\/categories$/);
    await assertZeroOverflow(page);
    await expect(page.locator('[data-blog-categories-table]')).toContainText('Hidden Category');

    const catName = `[${browserName}] Slice4 Category`;
    const catSlug = `${browserName}-slice4-category`;
    await page.locator('input[name="name"]').fill(catName);
    await page.locator('input[name="slug"]').fill(catSlug);
    await page.locator('input[name="description"]').fill('Temporary browser-scoped category');
    await page.locator('input[name="order"]').fill('9');
    await page.locator('[data-blog-category-submit]').click();

    const catRow = page.locator('[data-blog-category-row]', { hasText: catName });
    await expect(catRow).toBeVisible();
    await expect(catRow).toHaveClass(/odd:bg-\(--blog-surface\)/);
    await expect(catRow).toHaveClass(/even:bg-\(--blog-surface-subtle\)\/60/);
    const catId = await catRow.getAttribute('data-blog-category-row');

    await page.locator(`[data-blog-category-edit="${catId}"]`).click();
    await expect(page.locator('[data-blog-category-cancel]')).toBeVisible();
    const updatedCatName = `${catName} Updated`;
    await page.locator('input[name="name"]').fill(updatedCatName);
    await page.locator('[data-blog-category-submit]').click();
    await expect(page.locator(`[data-blog-category-row="${catId}"]`)).toContainText(updatedCatName);

    await page.locator(`[data-blog-category-pin="${catId}"]`).click();
    await expect(page.locator(`[data-blog-category-row="${catId}"]`)).toContainText('Pinned');

    await page.locator(`[data-blog-category-enable="${catId}"]`).click();
    await expect(page.locator(`[data-blog-category-row="${catId}"]`)).toContainText('Disabled');

    await page.locator(`[data-blog-category-delete="${catId}"]`).click();
    await page.locator(`[data-blog-confirm-category-delete="${catId}"]`).click();
    await expect(page.locator(`[data-blog-category-row="${catId}"]`)).toHaveCount(0);

    // Manage tags: striped table, create/edit/delete cleanup.
    await page.locator('[data-blog-nav-link="tags.manage"]').click();
    await expect(page).toHaveURL(/\/blog\/manage\/tags$/);
    await assertZeroOverflow(page);

    const tagName = `[${browserName}] Slice4Tag`;
    const tagSlug = `${browserName}-slice4-tag`;
    await page.locator('input[name="name"]').fill(tagName);
    await page.locator('input[name="slug"]').fill(tagSlug);
    await page.locator('[data-blog-tag-submit]').click();

    const tagRow = page.locator('[data-blog-tag-row]', { hasText: tagName });
    await expect(tagRow).toBeVisible();
    await expect(tagRow).toHaveClass(/odd:bg-\(--blog-surface\)/);
    await expect(tagRow).toHaveClass(/even:bg-\(--blog-surface-subtle\)\/60/);
    const tagId = await tagRow.getAttribute('data-blog-tag-row');

    await page.locator(`[data-blog-tag-edit="${tagId}"]`).click();
    await expect(page.locator('[data-blog-tag-cancel]')).toBeVisible();
    const updatedTagName = `${tagName}2`;
    await page.locator('input[name="name"]').fill(updatedTagName);
    await page.locator('[data-blog-tag-submit]').click();
    await expect(page.locator(`[data-blog-tag-row="${tagId}"]`)).toContainText(updatedTagName);

    await page.locator(`[data-blog-tag-delete="${tagId}"]`).click();
    await page.locator(`[data-blog-confirm-tag-delete="${tagId}"]`).click();
    await expect(page.locator(`[data-blog-tag-row="${tagId}"]`)).toHaveCount(0);

    // Create isolated browser-scoped post to exercise inline Pin/Lock/Enable/Unpublish and Moderation queue approval.
    await page.goto('/blog/posts/create');
    const modPostTitle = `[${browserName}] Slice4 Mod Post`;
    const modPostSlug = `${browserName}-slice4-mod-post-${Date.now()}`;
    await page.locator('[data-blog-post-category]').selectOption({ label: 'Engineering' });
    await page.locator('[data-blog-post-title]').fill(modPostTitle);
    await page.locator('[data-blog-post-slug]').fill(modPostSlug);
    await page.locator('[data-blog-publish-mode="publish"]').check();
    await page.locator('[data-composer-textarea]').fill('Moderation verification post body.');
    await page.locator('[data-blog-submit-post]').click();
    await expect(page).toHaveURL(new RegExp(`/blog/posts/${modPostSlug}$`));
    const modPostUrl = page.url();

    // Pin -> Lock (keeps Unlock visible while closing comments) -> Unlock -> Disable (redirects to /edit) -> Re-enable -> Unpublish (redirects to /edit) -> Republish.
    await page.locator('[data-blog-toggle-pin]').click();
    await expect(page.locator('[data-blog-toggle-pin]')).toContainText('Unpin');

    await page.locator('[data-blog-toggle-lock]').click();
    await expect(page.locator('[data-blog-toggle-lock]')).toContainText('Unlock');
    await expect(page.locator('[data-blog-comment-input]')).toHaveCount(0);

    await page.locator('[data-blog-toggle-lock]').click();
    await expect(page.locator('[data-blog-toggle-lock]')).toContainText('Lock');
    await expect(page.locator('[data-blog-comment-input]')).toBeVisible();

    await page.locator('[data-blog-toggle-enable]').click();
    await expect(page).toHaveURL(/\/edit$/);
    await page.locator('[data-blog-toggle-enable]').click();
    await expect(page.locator('[data-blog-toggle-enable]')).toContainText('Disable');

    await page.goto(modPostUrl);
    await page.locator('[data-blog-unpublish]').click();
    await expect(page).toHaveURL(/\/edit$/);
    await page.locator('[data-blog-publish-now]').click();
    await expect(page).toHaveURL(new RegExp(`/blog/posts/${modPostSlug}$`));

    // Second user flags the dedicated post so it enters the moderation queue with flag reason breakdown.
    const reviewerContext = await browser.newContext();
    const reviewerPage = await reviewerContext.newPage();
    const reviewerErrors = trackErrors(reviewerPage);
    await reviewerPage.goto('/_harness/login/user-reviewer');
    await reviewerPage.goto(modPostUrl);
    await reviewerPage.locator('[data-blog-flag-trigger="post"]').click();
    await reviewerPage.locator('[data-blog-flag-notes]').fill(`[${browserName}] Slice4 flag check`);
    await reviewerPage.locator('[data-blog-flag-submit]').click();
    await expect(reviewerPage.locator('[data-blog-flag-dialog]')).toHaveCount(0);
    await reviewerContext.close();
    expect(reviewerErrors).toEqual([]);

    // Editor visits Moderation, sees striped table row & flag notes, approves it, checks mobile overflow, and deletes post.
    await page.goto('/blog/moderation');
    const modRow = page.locator('[data-blog-moderation-row]', { hasText: modPostTitle });
    await expect(modRow).toBeVisible();
    await expect(modRow).toContainText(`[${browserName}] Slice4 flag check`);
    await expect(modRow).toHaveClass(/odd:bg-\(--blog-surface\)/);
    await expect(modRow).toHaveClass(/even:bg-\(--blog-surface-subtle\)\/60/);
    await modRow.locator('[data-blog-moderate-action="active"]').click();
    await expect(modRow).toHaveCount(0);

    await page.setViewportSize({ width: 375, height: 812 });
    for (const mobilePath of ['/blog/moderation', '/blog/manage/categories', '/blog/manage/tags']) {
        await page.goto(mobilePath);
        await assertZeroOverflow(page);
    }

    await page.setViewportSize({ width: 1280, height: 800 });
    await page.goto(`/blog/posts/${modPostSlug}/edit`);
    await page.locator('[data-blog-confirm-arm]').click();
    await page.locator('[data-blog-confirm-submit]').click();
    await expect(page).toHaveURL(/\/blog$/);
    await page.goto('/_harness/logout');

    expect(errors).toEqual([]);
});
