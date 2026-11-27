<div class="lp-field">
<label for="<?= $view->escape($props['id']) ?>"><?= $view->escape($props['label']) ?></label>
<div class="lp-select">
<select class="select" id="<?= $view->escape($props['id']) ?>" name="<?= $view->escape($props['id']) ?>"<?= $props['required'] ? ' required' : '' ?><?php if ($props['error'] !== null): ?> aria-invalid="true" aria-describedby="<?= $view->escape($props['id']) ?>-error"<?php endif ?>>
<?php foreach ($props['options'] as $option): ?>
<option value="<?= $view->escape($option['value']) ?>"<?= $option['value'] === $props['value'] ? ' selected' : '' ?>><?= $view->escape($option['label']) ?></option>
<?php endforeach ?>
</select>
<?= $view->ui('icon', ['name' => 'chevron-down']) ?>
</div>
<?php if ($props['error'] !== null): ?><span class="lp-field-error" id="<?= $view->escape($props['id']) ?>-error"><?= $view->escape($props['error']) ?></span><?php endif ?>
</div>
