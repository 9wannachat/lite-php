import { createRequire } from 'node:module';

const require = createRequire(new URL('../../tools/frontend/package.json', import.meta.url));
const { test, expect } = require('@playwright/test');
const { default: AxeBuilder } = require('@axe-core/playwright');

for (const [screen, width, height] of [['desktop', 1366, 900], ['tablet', 820, 912], ['mobile', 390, 844]]) {
    for (const theme of ['light', 'dark']) {
        test(screen + ' ' + theme + ' gallery visuals and accessible content', async ({ page }) => {
            await page.setViewportSize({ width, height });
            await page.emulateMedia({ colorScheme: theme });
            const errors = [];
            page.on('pageerror', (error) => errors.push(error.message));
            page.on('console', (message) => {
                if (message.type() === 'error') errors.push(message.text());
            });
            page.on('requestfailed', (request) => errors.push(request.url()));
            page.on('response', (response) => {
                if (response.status() >= 400 || !response.url().startsWith('http://127.0.0.1:18422/')) {
                    errors.push(String(response.status()) + ' ' + response.url());
                }
            });
            const assets = new Set();
            page.on('response', (response) => {
                if (new URL(response.url()).pathname.startsWith('/assets/') && response.ok()) {
                    assets.add(new URL(response.url()).pathname);
                }
            });
            await page.goto('/ui');
            await page.evaluate(() => document.fonts.ready);
            await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
            await expect(page.getByRole('heading', { name: 'Component gallery' })).toBeVisible();
            expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
            const audit = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa']).analyze();
            expect(audit.violations).toEqual([]);
            expect(errors).toEqual([]);
            expect([...assets].sort()).toEqual([
                '/assets/alpine-csp.js', '/assets/app.css', '/assets/app.js', '/assets/htmx.js',
                '/assets/icons.svg', '/assets/inter.woff2', '/assets/noto-sans-thai.woff2',
            ]);
            await expect(page).toHaveScreenshot(screen + '-' + theme + '.png', { fullPage: true, animations: 'disabled' });
        });
    }
}

test('Keyboard navigation, dialog and drawer focus, theme persistence and pagination', async ({ page }) => {
    await page.goto('/ui');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to content' })).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('#main')).toBeFocused();

    for (const [open, title] of [['Open dialog', 'Example dialog'], ['Open drawer', 'Example drawer']]) {
        const trigger = page.getByRole('button', { name: open });
        await trigger.focus();
        await page.keyboard.press('Enter');
        const dialog = page.getByRole('dialog', { name: title });
        await expect(dialog).toBeVisible();
        await expect(dialog.getByRole('button', { name: 'Close' })).toBeFocused();
        await page.keyboard.press('Tab');
        expect(await page.evaluate(() => document.activeElement === document.body || Boolean(document.activeElement.closest('dialog')))).toBe(true);
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(trigger).toBeFocused();
    }
    await page.getByRole('button', { name: 'Dark theme' }).click();
    await expect(page.getByRole('button', { name: 'Dark theme' })).toHaveAttribute('aria-pressed', 'true');
    await page.reload();
    await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
    await page.getByRole('link', { name: 'Next' }).click();
    await expect(page.getByRole('cell', { name: 'Harbor Office' })).toBeVisible();
});

test('HTMX handles validation and escapes submitted text while CSRF protects the POST', async ({ page, request }) => {
    await page.goto('/ui');
    expect(await page.evaluate(() => ({
        eval: htmx.config.allowEval,
        scripts: htmx.config.allowScriptTags,
        external: htmx.config.selfRequestsOnly,
        inlineStyles: htmx.config.includeIndicatorStyles,
    }))).toEqual({ eval: false, scripts: false, external: true, inlineStyles: false });
    expect((await request.post('/ui', { headers: { 'HX-Request': 'true' }, form: { name: 'No token' } })).status()).toBe(403);
    const field = page.getByRole('textbox', { name: 'Display name' });
    await field.fill(' ');
    const invalid = page.waitForResponse((response) => response.request().method() === 'POST' && response.status() === 422);
    await page.getByRole('button', { name: 'Submit example' }).click();
    await invalid;
    await expect(field).toHaveAttribute('aria-invalid', 'true');
    await expect(field).toBeFocused();
    await expect(page.getByText('Enter a name of 1–80 characters.')).toBeVisible();
    await field.fill('<b>ทดสอบ</b>');
    const valid = page.waitForResponse((response) =>
        response.request().method() === 'POST' && response.request().headers()['hx-request'] === 'true' && response.ok());
    await page.getByRole('button', { name: 'Submit example' }).click();
    await valid;
    await expect(page.getByText('Example submitted for <b>ทดสอบ</b>')).toBeVisible();
    await expect(page.locator('#gallery-form b')).toHaveCount(0);
});

test('Native SSR form remains usable without JavaScript', async ({ browser }) => {
    const context = await browser.newContext({ javaScriptEnabled: false, baseURL: 'http://127.0.0.1:18422' });
    try {
        const page = await context.newPage();
        await page.goto('/ui');
        await page.getByRole('textbox', { name: 'Display name' }).fill('SSR example');
        await page.getByRole('button', { name: 'Submit example' }).click();
        await expect(page.getByText('Example submitted for SSR example')).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Component gallery' })).toBeVisible();
    } finally {
        await context.close();
    }
});
