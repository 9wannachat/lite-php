<label class="lp-check" for="<?= $view->escape($props['id']) ?>">
<input class="checkbox" id="<?= $view->escape($props['id']) ?>" name="<?= $view->escape($props['id']) ?>" type="checkbox" value="1"<?= $props['checked'] ? ' checked' : '' ?>> <?= $view->escape($props['label']) ?>
</label>
