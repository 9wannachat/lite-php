import { createHash } from 'node:crypto';
import { copyFileSync, mkdirSync, readFileSync, readdirSync, writeFileSync } from 'node:fs';
import { spawnSync } from 'node:child_process';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const tool = dirname(fileURLToPath(import.meta.url));
const root = join(tool, '../..');
const assets = join(root, 'public/assets');
const notices = join(root, 'licenses/assets');
const modules = join(tool, 'node_modules');
mkdirSync(assets, { recursive: true });
mkdirSync(notices, { recursive: true });

const vendors = [
    ['tailwindcss', 'tailwindcss'],
    ['@tailwindcss/cli', 'tailwind-cli'],
    ['daisyui', 'daisyui'],
    ['@alpinejs/csp', 'alpine-csp', 'dist/cdn.min.js', 'alpine-csp.js'],
    ['@vue/reactivity', 'vue-reactivity'],
    ['@vue/shared', 'vue-shared'],
    ['htmx.org', 'htmx', 'dist/htmx.min.js', 'htmx.js'],
    ['lucide-static', 'lucide'],
    ['@fontsource-variable/inter', 'inter', 'files/inter-latin-wght-normal.woff2', 'inter.woff2'],
    ['@fontsource-variable/noto-sans-thai', 'noto-sans-thai', 'files/noto-sans-thai-thai-wght-normal.woff2', 'noto-sans-thai.woff2'],
];
const versions = {};
const generated = ['public/assets/app.css', 'public/assets/app.js', 'public/assets/icons.svg'];
for (const [pkg, notice, source, output] of vendors) {
    const base = join(modules, pkg);
    const metadata = JSON.parse(readFileSync(join(base, 'package.json'), 'utf8'));
    versions[pkg] = {version: metadata.version, license: metadata.license, notice: 'licenses/assets/' + notice + '.txt'};
    if (pkg !== '@alpinejs/csp') {
        copyFileSync(join(base, 'LICENSE'), join(notices, notice + '.txt'));
    } else if (metadata.version !== '3.17.5') {
        throw new Error('Update the upstream Alpine license notice when pinning a new Alpine version.');
    }
    generated.push(versions[pkg].notice);
    if (source) {
        copyFileSync(join(base, source), join(assets, output));
        generated.push('public/assets/' + output);
    }
}

const icons = ['panel-left', 'sun-moon', 'chevron-down', 'circle-help', 'x', 'plus'];
const symbols = icons.map((icon) => {
    const markup = readFileSync(join(modules, 'lucide-static/icons', icon + '.svg'), 'utf8');
    const body = markup.match(/<svg\b[^>]*>([\s\S]*?)<\/svg>/)?.[1].trim();
    if (!body) throw new Error('Missing Lucide paths for ' + icon);
    return '<symbol id="' + icon + '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        + ' stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + body + '</symbol>';
});
writeFileSync(join(assets, 'icons.svg'), '<svg xmlns="http://www.w3.org/2000/svg">\n' + symbols.join('\n') + '\n</svg>\n');

const build = spawnSync(process.execPath, [
    join(modules, '@tailwindcss/cli/dist/index.mjs'), '--input', join(tool, 'input.css'),
    '--output', join(assets, 'app.css'), '--minify',
], { cwd: tool, stdio: 'inherit' });
if (build.error || build.status !== 0) throw build.error ?? new Error('Tailwind build failed.');

const files = {};
for (const path of generated.sort()) {
    files[path] = createHash('sha256').update(readFileSync(join(root, path))).digest('hex');
}
function phpViews(directory) {
    return readdirSync(join(root, directory), { withFileTypes: true }).flatMap((entry) => {
        const path = directory + '/' + entry.name;
        if (entry.isDirectory()) return phpViews(path);
        if (entry.isFile() && entry.name.endsWith('.php')) return [path];
        return [];
    });
}

const sources = {};
const sourcePaths = [
    'tools/frontend/build.mjs', 'tools/frontend/input.css', 'tools/frontend/package.json',
    'tools/frontend/package-lock.json', ...phpViews('resources/views'),
];
for (const path of sourcePaths.sort()) {
    sources[path] = createHash('sha256').update(readFileSync(join(root, path))).digest('hex');
}
writeFileSync(join(root, 'ASSETS.json'), JSON.stringify({ versions, files, sources }, null, 2) + '\n');
