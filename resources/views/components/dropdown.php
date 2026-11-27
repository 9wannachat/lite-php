<details class="lp-dropdown">
<summary><?= $view->escape($props['label']) ?> <?= $view->ui('icon', ['name' => 'chevron-down']) ?></summary>
<?= $view->ui('navigation', ['label' => $props['label'], 'links' => $props['links']]) ?>
</details>
