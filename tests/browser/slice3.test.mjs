import { Buffer } from 'node:buffer';
import zlib from 'node:zlib';

import { expect, test } from '@playwright/test';

const CRC_TABLE = (() => {
    const table = new Uint32Array(256);

    for (let n = 0; n < 256; n += 1) {
        let c = n;

        for (let k = 0; k < 8; k += 1) {
            c = (c & 1) !== 0 ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
        }

        table[n] = c >>> 0;
    }

    return table;
})();

function crc32(buffer) {
    let crc = 0xffffffff;

    for (const byte of buffer) {
        crc = CRC_TABLE[(crc ^ byte) & 0xff] ^ (crc >>> 8);
    }

    return (crc ^ 0xffffffff) >>> 0;
}

function pngChunk(type, data) {
    const typeBuf = Buffer.from(type, 'ascii');
    const lenBuf = Buffer.alloc(4);
    lenBuf.writeUInt32BE(data.length, 0);
    const crcBuf = Buffer.alloc(4);
    crcBuf.writeUInt32BE(crc32(Buffer.concat([typeBuf, data])), 0);

    return Buffer.concat([lenBuf, typeBuf, data, crcBuf]);
}

function makeTestPngBuffer(width = 32, height = 32) {
    const header = Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]);
    const ihdr = Buffer.alloc(13);
    ihdr.writeUInt32BE(width, 0);
    ihdr.writeUInt32BE(height, 4);
    ihdr[8] = 8;
    ihdr[9] = 6;

    const raw = Buffer.alloc((width * 4 + 1) * height);

    for (let y = 0; y < height; y += 1) {
        const rowStart = y * (width * 4 + 1);
        raw[rowStart] = 0;

        for (let x = 0; x < width; x += 1) {
            const px = rowStart + 1 + x * 4;
            raw[px] = 124;
            raw[px + 1] = 58;
            raw[px + 2] = 237;
            raw[px + 3] = 255;
        }
    }

    const idat = zlib.deflateSync(raw);

    return Buffer.concat([
        header,
        pngChunk('IHDR', ihdr),
        pngChunk('IDAT', idat),
        pngChunk('IEND', Buffer.alloc(0)),
    ]);
}

test('covers authoring gates, cover and inline uploads, editorial queue publishing, bookmarks, flat comments CRUD, votes, flagging, and mobile overflow', async ({ page, browserName }) => {
    const errors = [];

    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });

    const slug = `slice3-lw-${browserName}-${Date.now()}`;
    const title = `Slice 3 Livewire Story ${browserName}`;
    const pngBuffer = makeTestPngBuffer(48, 36);

    await page.setViewportSize({ width: 1280, height: 900 });

    // a. Guest 401 on protected routes.
    await page.request.get('/_harness/logout');
    for (const protectedPath of ['/blog/posts/create', '/blog/drafts', '/blog/bookmarks']) {
        const response = await page.request.get(protectedPath);
        expect(response.status()).toBe(401);
    }

    // b. Ordinary reader 403 on create/drafts, 200 on bookmarks.
    await page.goto('/_harness/login/user-reader');
    expect((await page.request.get('/blog/posts/create')).status()).toBe(403);
    expect((await page.request.get('/blog/drafts')).status()).toBe(403);
    expect((await page.goto('/blog/bookmarks'))?.status()).toBe(200);

    // c. Contributor creates draft with cover + inline image, underline ++...++, striped GFM table, preview, and fails closed on drafts scope.
    await page.goto('/_harness/login/user-contrib');
    await page.goto('/blog/posts/create');
    await expect(page.locator('[data-blog-submit-post]')).toContainText('Save Draft');
    await expect(page.locator('[data-blog-publish-mode="publish"]')).toHaveCount(0);

    await page.locator('[data-blog-post-category]').selectOption({ label: 'Engineering' });
    await page.locator('[data-blog-post-title]').fill(title);
    await page.locator('[data-blog-post-slug]').fill(slug);
    await page.locator('[data-blog-post-excerpt]').fill('Contributor browser teaser');

    await page.locator('[data-blog-cover-input]').setInputFiles({
        name: 'cover.png',
        mimeType: 'image/png',
        buffer: pngBuffer,
    });
    await expect(page.locator('[data-blog-cover-preview]')).toBeVisible();
    await expect.poll(() => page.locator('[data-blog-cover-preview]').evaluate((el) => el.complete && el.naturalWidth > 0)).toBe(true);

    await page.locator('[data-composer-file-input]').setInputFiles({
        name: 'inline.png',
        mimeType: 'image/png',
        buffer: pngBuffer,
    });
    await expect.poll(() => page.locator('[data-composer-textarea]').inputValue()).toContain('![image](');

    await page.locator('[data-composer-action="underline"]').click();
    await expect.poll(() => page.locator('[data-composer-textarea]').inputValue()).toContain('++underlined text++');
    await page.locator('[data-composer-textarea]').evaluate((el) => {
        el.setSelectionRange(el.value.length, el.value.length);
    });
    await page.locator('[data-composer-textarea]').press('Enter');
    await page.locator('[data-composer-action="table"]').click();
    await expect.poll(() => page.locator('[data-composer-textarea]').inputValue()).toContain('| Column A | Column B |');

    await page.locator('[data-composer-tab="preview"]').click();
    await expect(page.locator('[data-composer-preview] u')).toContainText('underlined text');
    await expect(page.locator('[data-composer-preview] table')).toBeVisible();
    const previewRowBgs = await page.locator('[data-composer-preview] table tbody tr').evaluateAll(
        (rows) => rows.map((row) => getComputedStyle(row).backgroundColor),
    );
    expect(previewRowBgs.length).toBeGreaterThan(0);

    await page.locator('[data-blog-submit-post]').click();
    await expect(page).toHaveURL(new RegExp(`/blog/posts/${slug}/edit$`));

    await page.goto('/blog/drafts?scope=all');
    await expect(page.locator('[data-blog-drafts-table]')).toBeVisible();
    await expect(page.locator('[data-blog-drafts-table]')).toContainText(title);
    await expect(page.locator('[data-blog-draft-scope="all"]')).toHaveCount(0);

    // d. Editor uses Editorial Queue (All Authors), sees contributor byline, publishes, clears cover image, and tests unpublish/republish.
    await page.goto('/_harness/login/user-editor');
    await page.goto('/blog/drafts');
    await page.locator('[data-blog-draft-scope="all"]').click();
    const targetRow = page.locator('[data-blog-draft-row]', { hasText: title });
    await expect(targetRow).toBeVisible();
    await expect(targetRow).toContainText('Clara Contributor');

    await targetRow.locator('[data-blog-draft-publish]').click();
    await expect(targetRow).toHaveCount(0);

    await page.goto(`/blog/posts/${slug}`);
    await expect(page.locator('[data-blog-post]')).toContainText('Clara Contributor');
    await expect(page.locator('[data-blog-featured-image]')).toBeVisible();
    await expect.poll(() => page.locator('[data-blog-featured-image]').evaluate((el) => el.complete && el.naturalWidth > 0)).toBe(true);
    await expect.poll(() => page.locator('[data-blog-post] .studeo-blog-prose img').first().evaluate((el) => el.complete && el.naturalWidth > 0)).toBe(true);

    await page.locator('[data-blog-edit-post]').click();
    await expect(page).toHaveURL(new RegExp(`/blog/posts/${slug}/edit$`));
    await page.locator('[data-blog-cover-clear]').click();
    await expect(page.locator('[data-blog-cover-preview]')).toHaveCount(0);
    await page.locator('[data-blog-submit-post]').click();
    await expect(page).toHaveURL(new RegExp(`/blog/posts/${slug}$`));
    await expect(page.locator('[data-blog-featured-image]')).toHaveCount(0);

    await page.locator('[data-blog-edit-post]').click();
    await page.locator('[data-blog-unpublish]').click();
    await expect(page.locator('[data-blog-nonpublic-notice]')).toBeVisible();
    await page.locator('[data-blog-publish-now]').click();
    await expect(page).toHaveURL(new RegExp(`/blog/posts/${slug}$`));

    // e. Reviewer votes, bookmarks, removes bookmark, creates/edits/deletes flat comment, and flags twice (second shows duplicate error).
    await page.goto('/_harness/login/user-reviewer');
    await page.goto(`/blog/posts/${slug}`);
    await page.locator('[data-blog-post-like]').click();
    await expect(page.locator('[data-blog-score]')).toHaveAttribute('data-blog-score', '1');
    await page.locator('[data-blog-post-bookmark]').click();
    await expect(page.locator('[data-blog-post-bookmark]')).toHaveAttribute('aria-pressed', 'true');

    await page.goto('/blog/bookmarks');
    await expect(page.locator('[data-blog-bookmark-item]')).toContainText(title);
    await page.locator('[data-blog-bookmark-remove]').first().click();
    await expect(page.locator('[data-blog-bookmark-item]')).toHaveCount(0);

    await page.goto(`/blog/posts/${slug}`);
    await page.locator('[data-blog-comment-input]').fill('Reviewer ++flat++ browser comment');
    await page.locator('[data-blog-comment-submit]').click();
    const commentCard = page.locator('[data-blog-comment]').filter({ hasText: 'Reviewer' });
    await expect(commentCard).toBeVisible();
    await expect(commentCard.locator('u')).toContainText('flat');

    await commentCard.locator('[data-blog-comment-edit]').click();
    await commentCard.locator('[data-blog-comment-edit-input]').fill('Updated flat browser insight');
    await commentCard.locator('[data-blog-comment-edit-save]').click();
    await expect(commentCard).toContainText('Updated flat browser insight');

    await page.locator('[data-blog-flag-trigger="post"]').click();
    await expect(page.locator('[data-blog-flag-dialog]')).toBeVisible();
    await page.locator('[data-blog-flag-reason]').selectOption('off_topic');
    await page.locator('[data-blog-flag-notes]').fill('Needs clearer tags');
    await page.locator('[data-blog-flag-submit]').click();
    await expect(page.locator('[data-blog-flag-dialog]')).toHaveCount(0);

    await page.locator('[data-blog-flag-trigger="post"]').click();
    await page.locator('[data-blog-flag-submit]').click();
    await expect(page.locator('[data-blog-flag-error]')).toBeVisible();
    await page.locator('[data-blog-flag-close]').click();
    await expect(page.locator('[data-blog-flag-dialog]')).toHaveCount(0);

    await commentCard.locator('[data-blog-confirm-arm]').click();
    await commentCard.locator('[data-blog-comment-delete]').click();
    await expect(page.locator('[data-blog-comment]', { hasText: 'Updated flat browser insight' })).toHaveCount(0);

    // f & g. Mobile overflow checks and editor two-step delete cleanup.
    await page.goto('/_harness/login/user-editor');
    await page.setViewportSize({ width: 390, height: 844 });
    for (const responsiveUrl of ['/blog/posts/create', '/blog/drafts']) {
        await page.goto(responsiveUrl);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth);
        expect(overflow, responsiveUrl).toBe(false);
    }

    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto(`/blog/posts/${slug}/edit`);
    await page.locator('[data-blog-confirm-arm]').click();
    await page.locator('[data-blog-confirm-submit]').click();
    await expect(page).toHaveURL(/\/blog$/);
    await expect(page.locator('body')).not.toContainText(title);

    expect(errors).toEqual([]);
});
