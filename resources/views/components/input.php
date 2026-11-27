<div class="lp-field">
<label for="<?= $view->escape($props['id']) ?>"><?= $view->escape($props['label']) ?></label>
<input class="input" id="<?= $view->escape($props['id']) ?>" name="<?= $view->escape($props['name'] ?? $props['id']) ?>" type="<?= $view->escape($props['type'] ?? 'text') ?>" value="<?= $view->escape($props['value']) ?>"<?php if ($props['maxLength'] !== null): ?> maxlength="<?= $view->escape($props['maxLength']) ?>"<?php endif ?><?= $props['required'] ? ' required' : '' ?><?php if ($props['error'] !== null): ?> aria-invalid="true" aria-describedby="<?= $view->escape($props['id']) ?>-error"<?php endif ?>>
<?php if ($props['error'] !== null): ?><span class="lp-field-error" id="<?= $view->escape($props['id']) ?>-error"><?= $view->escape($props['error']) ?></span><?php endif ?>
</div>
