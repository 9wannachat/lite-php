<?php $variant = $props['variant'] ?? 'primary'; ?>
<?php if ($props['href'] !== null): ?>
<a class="btn lp-btn lp-<?= $view->escape($variant) ?>" href="<?= $view->escape($props['href']) ?>"><?= $view->escape($props['label']) ?></a>
<?php else: ?>
<button class="btn lp-btn lp-<?= $view->escape($variant) ?>" type="<?= $view->escape($props['type'] ?? 'button') ?>"<?php if ($props['target'] !== null): ?> data-dialog-open="<?= $view->escape($props['target']) ?>" aria-haspopup="dialog" aria-controls="<?= $view->escape($props['target']) ?>"<?php endif ?><?= $props['disabled'] ? ' disabled' : '' ?>><?= $view->escape($props['label']) ?></button>
<?php endif ?>
