<!doctype html>
<html lang="<?= $view->escape($language ?? 'en') ?>" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="htmx-config" content='{"allowEval":false,"allowScriptTags":false,"includeIndicatorStyles":false,"selfRequestsOnly":true,"historyCacheSize":0}'>
<title><?= $view->escape($title) ?> · LitePHP</title>
<link rel="stylesheet" href="<?= $view->escape($view->asset('app.css')) ?>">
<script defer src="<?= $view->escape($view->asset('app.js')) ?>"></script>
<script defer src="<?= $view->escape($view->asset('alpine-csp.js')) ?>"></script>
<script defer src="<?= $view->escape($view->asset('htmx.js')) ?>"></script>
</head>
<body>
<a class="lp-skip" href="#main">Skip to content</a>
<header class="lp-header">
    <a href="<?= $view->escape($view->route('home')) ?>" class="lp-brand">LitePHP</a>
    <button type="button" class="btn lp-btn lp-neutral lp-theme" x-data="liteTheme" x-on:click="toggle" x-bind:aria-pressed="dark" aria-label="Dark theme">
        <?= $view->ui('icon', ['name' => 'sun-moon']) ?><span>Theme</span>
    </button>
</header>
<div class="lp-shell">
<?= $view->ui('sidebar', ['label' => 'Main navigation', 'links' => $navigation, 'current' => $current]) ?>
<main id="main" tabindex="-1" class="lp-main"><?= $view->yield('content') ?></main>
</div>
</body>
</html>
