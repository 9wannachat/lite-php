<nav aria-label="<?= $view->escape($props['label']) ?>">
<ul class="lp-navigation">
<?php foreach ($props['links'] as $link): ?>
<li><a href="<?= $view->escape($link['href']) ?>"<?= $link['href'] === $props['current'] ? ' aria-current="page"' : '' ?>><?= $view->escape($link['label']) ?></a></li>
<?php endforeach ?>
</ul>
</nav>
