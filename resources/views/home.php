<?php $view->layout('layouts/app'); ?>
<h1>LitePHP</h1>
<p class="lp-muted">Lightweight. Dependency-free PHP runtime. Deployment-ready.</p>
<?php if (count($navigation) > 1): ?>
<div class="lp-row">
<?php foreach (array_slice($navigation, 1) as $link): ?>
<?= $view->ui('button', ['label' => $link['label'], 'href' => $link['href']]) ?>
<?php endforeach ?>
</div>
<?php endif ?>
