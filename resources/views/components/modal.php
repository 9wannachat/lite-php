<dialog class="lp-dialog<?= $component === 'drawer' ? ' lp-drawer' : '' ?>" id="<?= $view->escape($props['id']) ?>" aria-labelledby="<?= $view->escape($props['id']) ?>-title" aria-describedby="<?= $view->escape($props['id']) ?>-description">
<h2 id="<?= $view->escape($props['id']) ?>-title"><?= $view->escape($props['title']) ?></h2>
<p id="<?= $view->escape($props['id']) ?>-description"><?= $view->escape($props['message']) ?></p>
<form method="dialog"><button class="btn lp-btn lp-neutral" autofocus>Close</button></form>
</dialog>
