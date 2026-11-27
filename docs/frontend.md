# Frontend and UI components

[ภาษาไทย](th/frontend.md)

LitePHP renders HTML with PHP. Ready-to-use mode serves the committed Tailwind/daisyUI stylesheet, Alpine CSP, HTMX, Lucide symbols, and Inter and Noto Sans Thai fonts from public/assets. The [asset manifest](../ASSETS.json) records pinned versions and SHA-256 checksums. License notices are included in the production ZIP.

## Use the built-in components

    <?= $view->ui('button', ['label' => 'Save', 'variant' => 'primary', 'type' => 'submit']) ?>

Inside a PHP view, select layouts/app with $view->layout(). Pass title, navigation (a list of label and href pairs), and current (the active path). Optional language sets the HTML lang attribute. Place app-defined markup directly in the trusted page template or section. Individual component props never accept HTML.

| Components | Properties |
|---|---|
| button | label; optional variant, type, href, target (dialog ID), disabled |
| input | id, label; optional name, value, type, required, maxLength, error |
| select | id, label, options (label/value pairs); optional value, required, error |
| checkbox | id, label; optional checked |
| sidebar, navigation | label, links (label/href pairs); optional current |
| table | label, columns (strings), rows (lists of text cells) |
| pagination | page, pages; optional previous, next |
| modal, drawer | id, title, message |
| dropdown | label, links (label/href pairs) |
| toast, alert | message; optional variant |
| badge | label; optional variant |
| loading | message |
| empty, error | title, message |
| icon | name from the bundled Lucide symbol set |

Variants are primary, neutral, info, success, warning, and error. Props are validated before rendering. URLs for links are same-origin absolute paths. Assign IDs uniquely within each page. Use labels and visible feedback. Keep shared typography, spacing, and status colors in existing tokens.

The theme control honors system preference and remembers a manual choice locally when the browser allows it. Test Thai text using the bundled Thai font and set lang to th for Thai pages.

## Gallery and HTMX

On a local development server, enable the gallery explicitly.

    LITEPHP_UI_GALLERY=1 LITEPHP_SECURE_COOKIES=0 php -S 127.0.0.1:8080 -t public public/index.php

Visit /ui. The gallery is disabled by default and should be left disabled on public deployments. It demonstrates progressively enhanced forms, pagination, and native modal focus behavior. The form sends the existing CSRF field for both native and HTMX requests. HTMX accepts same-origin requests only, disables evaluated expressions and response script tags, and uses bundled indicator CSS. Render fragments through server-side PHP templates with the same escaping and authorization as full responses.

## Advanced mode

Developers who need new utilities or asset changes can use Node and npm locally. Existing supported styles and components require no rebuild.

    npm --prefix tools/frontend ci --ignore-scripts
    npm --prefix tools/frontend run build

Add utility classes literally to the source files or explicit source list in tools/frontend/input.css, keeping approved design tokens. The build refreshes generated assets, notices, and checksums. Verify the diff before packaging. Obtain approval before changing browser dependency pins.

Run browser and visual checks after installing the pinned Playwright Chromium build. Ensure PHP CLI 8.2+ is on PATH.

    cd tools/frontend
    npx --no-install playwright install chromium
    npm test

Screenshot baselines use platform-specific filenames. Review any intentional differences before updating them with npm test -- --update-snapshots. Run php tests/run.php from the repository root for the native suite. See [deployment](deployment.md) to build a production ZIP.
