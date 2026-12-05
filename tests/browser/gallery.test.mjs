import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

import { expect, test } from '@playwright/test';

import { artisan } from './support/host.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const bin = (name) => path.join(root, 'node_modules/.bin', name);
const committed = path.join(root, 'dist/blog-livewire.js');

function buildInto(folder, cwd = root) {
    const output = path.join(cwd, folder);

    fs.rmSync(output, { recursive: true, force: true });
    execFileSync(bin('vite'), ['build', '--outDir', folder, '--emptyOutDir'], { cwd, stdio: 'ignore' });

    return path.join(output, 'blog-livewire.js');
}

test('gallery renders all 13 canonical screens, noindex meta, CSS tokens, and compiled JS without errors', async ({ page }) => {
    const errors = [];

    page.on('console', (message) => {
        if (message.type() === 'error') {
            errors.push(`console.error: ${message.text()}`);
        }
    });
    page.on('pageerror', (error) => {
        errors.push(`pageerror: ${error.message}`);
    });

    await page.goto('/blog-livewire-gallery');

    await expect(page.locator('tr[data-screen]')).toHaveCount(13);
    await expect(page.locator('tr[data-screen="index"]')).toContainText('/blog');
    await expect(page.locator('tr[data-screen="index"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="category"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="tag"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="search"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="leaderboard"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="post.show"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="post.create"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="post.edit"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="drafts"]')).toContainText('/blog/drafts');
    await expect(page.locator('tr[data-screen="drafts"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="bookmarks"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="moderation"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="categories.manage"]')).toContainText('provided');
    await expect(page.locator('tr[data-screen="tags.manage"]')).toContainText('provided');
    await expect(page.locator('meta[name="robots"]')).toHaveAttribute('content', 'noindex, nofollow');

    const primaryBg = await page.locator('#blog-primary-probe').evaluate((el) => getComputedStyle(el).backgroundColor);
    const tokenColor = await page.locator('#blog-token-probe').evaluate((el) => getComputedStyle(el).color);
    const scriptReady = await page.evaluate(() => document.documentElement.dataset.blogLivewireScript);

    expect(primaryBg).toBe('rgb(124, 58, 237)');
    expect(tokenColor).toBe('rgb(124, 58, 237)');
    expect(scriptReady).toBe('ready');
    expect(errors).toEqual([]);
});

test('install command runs non-destructively in host and reports asset guidance', ({ browserName }) => {
    test.skip(browserName !== 'chromium', 'CLI verification runs once');

    const output = artisan('blog-livewire:install', '--no-interaction');

    expect(output).toContain('Add to resources/css/app.css:');
    expect(output).toContain('Add to resources/js/app.js:');
    expect(output).toContain('Next: build assets');
});

test('compiled script is reproducible across directories, excludes Alpine, and passes tsc', ({ browserName }) => {
    test.skip(browserName !== 'chromium', 'Build verification runs once');

    const builtHere = buildInto('build/rebuild-here');
    assert.equal(fs.readFileSync(builtHere, 'utf8'), fs.readFileSync(committed, 'utf8'));

    const copy = path.join(root, 'build/rebuild-copy/nested');
    fs.rmSync(path.join(root, 'build/rebuild-copy'), { recursive: true, force: true });
    fs.mkdirSync(copy, { recursive: true });

    for (const name of ['resources/js', 'vite.config.ts', 'tsconfig.json', 'package.json']) {
        fs.mkdirSync(path.dirname(path.join(copy, name)), { recursive: true });
        fs.cpSync(path.join(root, name), path.join(copy, name), { recursive: true });
    }

    fs.symlinkSync(path.join(root, 'node_modules'), path.join(copy, 'node_modules'));

    const builtNested = buildInto('out', copy);
    assert.equal(fs.readFileSync(builtNested, 'utf8'), fs.readFileSync(committed, 'utf8'));
    assert.equal(fs.readFileSync(committed, 'utf8').includes('alpinejs'), false);

    execFileSync(bin('tsc'), ['--noEmit'], { cwd: root, stdio: 'pipe' });

    fs.rmSync(path.join(root, 'build/rebuild-here'), { recursive: true, force: true });
    fs.rmSync(path.join(root, 'build/rebuild-copy'), { recursive: true, force: true });
});
