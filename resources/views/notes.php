<!doctype html>
<html lang="en">
<meta charset="utf-8">
<title>Notes · LitePHP</title>
<h1>Notes</h1>
<?php foreach ($errors['title'] ?? [] as $error): ?>
    <p role="alert"><?= $view->escape($error['message']) ?></p>
<?php endforeach ?>
<form method="post" action="/notes">
    <?= $view->csrfField() ?>
    <label>New note <input name="title" required maxlength="120"></label>
    <button>Create</button>
</form>
<ul>
<?php foreach ($notes as $note): ?>
    <li>
        <form method="post" action="/notes/<?= $view->escape($note['id']) ?>">
            <?= $view->csrfField() ?>
            <label>Title <input name="title" value="<?= $view->escape($note['title']) ?>" required maxlength="120"></label>
            <button>Save</button>
        </form>
        <form method="post" action="/notes/<?= $view->escape($note['id']) ?>/delete">
            <?= $view->csrfField() ?>
            <button>Delete note <?= $view->escape($note['id']) ?></button>
        </form>
    </li>
<?php endforeach ?>
</ul>
<p><a href="/">Home</a></p>
</html>
