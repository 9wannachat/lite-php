<div class="lp-table" tabindex="0" role="region" aria-label="<?= $view->escape($props['label']) ?>">
<table class="table">
<caption><?= $view->escape($props['label']) ?></caption>
<thead><tr><?php foreach ($props['columns'] as $column): ?><th scope="col"><?= $view->escape($column) ?></th><?php endforeach ?></tr></thead>
<tbody><?php foreach ($props['rows'] as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= $view->escape($cell) ?></td><?php endforeach ?></tr><?php endforeach ?></tbody>
</table>
</div>
