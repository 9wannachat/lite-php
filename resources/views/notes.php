<?php $view->layout('layouts/app'); ?>
<h1>Notes</h1>
<?php foreach ($errors['title'] ?? [] as $error): ?>
    <?= $view->ui('alert', ['message' => $error['message'], 'variant' => 'error']) ?>
<?php endforeach ?>
<form class="lp-stack" method="post" action="<?= $view->escape($view->route('notes.create')) ?>">
    <?= $view->csrfField() ?>
    <?= $view->ui('input', ['id' => 'new-note', 'name' => 'title', 'label' => 'New note', 'required' => true, 'maxLength' => 120]) ?>
    <?= $view->ui('button', ['label' => 'Create', 'type' => 'submit']) ?>
</form>
<ul class="lp-notes">
<?php foreach ($notes as $note): ?>
    <li>
        <form class="lp-stack" method="post" action="<?= $view->escape($view->route('notes.update', ['id' => (string) $note['id']])) ?>">
            <?= $view->csrfField() ?>
            <?= $view->ui('input', ['id' => 'note-' . $note['id'], 'name' => 'title', 'label' => 'Title', 'value' => $note['title'], 'required' => true, 'maxLength' => 120]) ?>
            <?= $view->ui('button', ['label' => 'Save', 'type' => 'submit']) ?>
        </form>
        <form class="lp-stack" method="post" action="<?= $view->escape($view->route('notes.delete', ['id' => (string) $note['id']])) ?>">
            <?= $view->csrfField() ?>
            <?= $view->ui('button', ['label' => 'Delete note ' . $note['id'], 'type' => 'submit', 'variant' => 'error']) ?>
        </form>
    </li>
<?php endforeach ?>
</ul>
