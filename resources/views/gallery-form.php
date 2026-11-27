<form id="gallery-form" class="lp-stack" method="post" action="<?= $view->escape($view->route('ui.submit')) ?>" hx-post="<?= $view->escape($view->route('ui.submit')) ?>" hx-target="this" hx-swap="outerHTML" hx-indicator="#gallery-progress">
    <?= $view->csrfField() ?>
    <?= $view->ui('input', ['id' => 'name', 'label' => 'Display name', 'value' => $name, 'error' => $error, 'required' => true]) ?>
    <?= $view->ui('select', ['id' => 'locale', 'label' => 'Language', 'options' => [
        ['label' => 'English', 'value' => 'en'], ['label' => 'ภาษาไทย', 'value' => 'th'],
    ]]) ?>
    <?= $view->ui('checkbox', ['id' => 'updates', 'label' => 'Email updates']) ?>
    <div class="lp-row"><?= $view->ui('button', ['type' => 'submit', 'label' => 'Submit example']) ?>
    <span id="gallery-progress" class="htmx-indicator"><?= $view->ui('loading', ['message' => 'Submitting…']) ?></span></div>
    <?php if ($saved): ?><?= $view->ui('toast', ['message' => 'Example submitted for ' . $name, 'variant' => 'success']) ?><?php endif ?>
</form>
