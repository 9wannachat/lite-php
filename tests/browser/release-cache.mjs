import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const require = createRequire(new URL('../../tools/frontend/package.json', import.meta.url));
const { chromium } = require('@playwright/test');
const url = new URL(process.argv[2]);
assert.equal(url.hostname, '127.0.0.1', 'Use a disposable local deployment.');
const browser = await chromium.launch();

try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const navigation = await page.goto(url.href);
    assert.equal(navigation.status(), 200);
    assert.match(navigation.headers()['cache-control'], /no-cache/);
    const href = await page.locator('link[rel="stylesheet"]').getAttribute('href');
    const stylesheet = new URL(href, url);
    assert.equal(stylesheet.origin, url.origin);
    assert.match(stylesheet.pathname, /\/assets\/app\.[a-f0-9]{16}\.css$/);
    const session = await context.newCDPSession(page);
    const requested = new Set();
    const cached = new Set();
    await session.send('Network.enable');
    session.on('Network.requestWillBeSent', (event) => {
        if (event.request.url === stylesheet.href) requested.add(event.requestId);
    });
    session.on('Network.requestServedFromCache', (event) => cached.add(event.requestId));
    session.on('Network.responseReceived', (event) => {
        if (event.response.fromDiskCache) cached.add(event.requestId);
    });
    const result = await page.evaluate(async (asset) => {
        const response = await fetch(asset, { cache: 'force-cache' });
        return { status: response.status, cache: response.headers.get('Cache-Control'), size: (await response.text()).length };
    }, stylesheet.href);
    assert.equal(result.status, 200);
    assert.match(result.cache, /max-age=31536000.*immutable/);
    assert.ok(result.size > 0);
    assert.ok([...requested].some((id) => cached.has(id)), 'Chromium must reuse the cached hashed stylesheet.');
    console.log('PASS Chromium reused the immutable production stylesheet and HTML required revalidation.');
} finally {
    await browser.close();
}
