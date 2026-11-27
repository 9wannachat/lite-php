<nav class="lp-row" aria-label="Pagination">
<?php if ($props['previous'] !== null): ?><?= $view->ui('button', ['label' => 'Previous', 'variant' => 'neutral', 'href' => $props['previous']]) ?><?php endif ?>
<span aria-current="page">Page <?= $view->escape($props['page']) ?> of <?= $view->escape($props['pages']) ?></span>
<?php if ($props['next'] !== null): ?><?= $view->ui('button', ['label' => 'Next', 'variant' => 'neutral', 'href' => $props['next']]) ?><?php endif ?>
</nav>
