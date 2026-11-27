<div class="alert lp-status lp-tone-<?= $view->escape($props['variant'] ?? 'info') ?>" role="<?= $props['variant'] === 'error' ? 'alert' : 'status' ?>"><?= $view->escape($props['message']) ?></div>
