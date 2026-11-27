import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';

const require = createRequire(new URL('../../tools/frontend/package.json', import.meta.url));
const { defineConfig } = require('@playwright/test');
const root = fileURLToPath(new URL('../../', import.meta.url));
const baseURL = 'http://127.0.0.1:18422';

export default defineConfig({
    testDir: '.',
    testMatch: 'ui.spec.mjs',
    outputDir: 'actual',
    snapshotPathTemplate: '{testDir}/snapshots/{arg}{-platform}{ext}',
    use: { baseURL, browserName: 'chromium', reducedMotion: 'reduce' },
    webServer: {
        command: 'php -S 127.0.0.1:18422 -t public public/index.php',
        cwd: root,
        url: baseURL,
        env: { LITEPHP_UI_GALLERY: '1', LITEPHP_SECURE_COOKIES: '0', LITEPHP_HOSTS: '127.0.0.1', LITEPHP_DEBUG: '0' },
    },
});
