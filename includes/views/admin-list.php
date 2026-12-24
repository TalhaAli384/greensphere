<?php
/**
 * Standard admin list: heading, search, status filter, table, pagination.
 * Expects: $title, $text, $button, $statuses, $res, $heads, $row (callable returning cells), $empty.
 */
$layout = 'app';
require ROOT . '/includes/header.php';
echo app_head($title, $text, $button ?? ''); ?>
<form class="filters js-filter"><input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search" aria-label="Search"><?php foreach ($statuses ?? [] as $name => $options): ?><select class="form-select" name="<?= $name ?>" aria-label="<?= ucfirst($name) ?>"><?php foreach ($options as $k => $t): ?><option value="<?= e($k) ?>"<?= (string) $k === get_str($name) ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select><?php endforeach ?></form>
<div id="results"><?php if (!$res['rows']): echo empty_state('bi-inbox', 'Nothing here', $empty); else: ?><div class="table-x"><table><thead><tr><?php foreach ($heads as $h): ?><th><?= e($h) ?></th><?php endforeach ?><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody><?php foreach ($res['rows'] as $r): $cells = $row($r); $last = array_pop($cells); ?><tr><?php foreach ($cells as $c): ?><td><?= $c ?></td><?php endforeach ?><td><div class="row-actions"><?= $last ?></div></td></tr><?php endforeach ?></tbody></table></div><?= pagination($res); endif ?></div>
