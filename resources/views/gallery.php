<?php $view->layout('layouts/app'); ?>
<h1>Component gallery</h1>
<p class="lp-muted">Reusable PHP components with built-in validation and accessible interactions.</p>
<nav class="lp-jump" aria-label="On this page">
    <a href="#forms">Forms</a><a href="#data">Data</a><a href="#overlays">Overlays</a><a href="#feedback">Feedback</a>
</nav>
<section class="lp-section" id="forms" aria-labelledby="forms-title">
    <h2 id="forms-title">Forms</h2>
    <?= $view->partial('gallery-form', ['name' => $name, 'error' => $error, 'saved' => $saved]) ?>
</section>
<section class="lp-section" id="data" aria-labelledby="data-title">
    <h2 id="data-title">Data</h2>
    <?= $view->ui('table', ['label' => 'Example accounts', 'columns' => ['Name', 'Language', 'Status'], 'rows' => $page === 1
        ? [['Studio North', 'English', 'Active'], ['ทีมออกแบบ', 'ภาษาไทย', 'Pending']]
        : [['Harbor Office', 'English', 'Active'], ['ทีมสนับสนุน', 'ภาษาไทย', 'Active']]]) ?>
    <?= $view->ui('pagination', ['page' => $page, 'pages' => 2,
        'previous' => $page === 2 ? $view->route('ui.gallery') . '#data' : null, 'next' => $page === 1 ? $view->route('ui.gallery') . '?page=2#data' : null]) ?>
</section>
<section class="lp-section" id="overlays" aria-labelledby="overlays-title">
    <h2 id="overlays-title">Overlays</h2>
    <div class="lp-row">
        <?= $view->ui('button', ['label' => 'Open dialog', 'target' => 'sample-modal']) ?>
        <?= $view->ui('button', ['label' => 'Open drawer', 'target' => 'sample-drawer', 'variant' => 'neutral']) ?>
        <?= $view->ui('dropdown', ['label' => 'Jump to', 'links' => [
            ['label' => 'Forms', 'href' => $view->route('ui.gallery') . '#forms'], ['label' => 'Data', 'href' => $view->route('ui.gallery') . '#data'],
        ]]) ?>
    </div>
    <?= $view->ui('modal', ['id' => 'sample-modal', 'title' => 'Example dialog', 'message' => 'Press Escape or choose Close to return to the trigger.']) ?>
    <?= $view->ui('drawer', ['id' => 'sample-drawer', 'title' => 'Example drawer', 'message' => 'A panel for focused work without leaving the current page.']) ?>
</section>
<section class="lp-section" id="feedback" aria-labelledby="feedback-title">
    <h2 id="feedback-title">Feedback</h2>
    <div class="lp-row">
        <?= $view->ui('badge', ['label' => 'Active', 'variant' => 'success']) ?>
        <?= $view->ui('badge', ['label' => 'Pending', 'variant' => 'warning']) ?>
        <?= $view->ui('loading', ['message' => 'Loading…']) ?>
    </div>
    <?= $view->ui('alert', ['message' => 'Your preferences were saved.', 'variant' => 'success']) ?>
    <?= $view->ui('empty', ['title' => 'No results yet', 'message' => 'Add a record or change your filter.']) ?>
    <?= $view->ui('error', ['title' => 'Unable to load records', 'message' => 'Try again after checking your connection.']) ?>
</section>
