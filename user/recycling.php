<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$rows = all('SELECT x.*, c.name center, m.name material FROM recycling_contributions x JOIN recycling_centers c ON c.id=x.center_id JOIN recycling_materials m ON m.id=x.material_id WHERE x.user_id=? ORDER BY x.contributed_on DESC, x.id DESC LIMIT 50', [$u['id']]);
$mine = all('SELECT name,city,status FROM recycling_centers WHERE submitted_by=? ORDER BY id DESC LIMIT 20', [$u['id']]);
$centers = array_column(all("SELECT id, CONCAT(name,', ',city) n FROM recycling_centers WHERE status='Verified' ORDER BY name"), 'n', 'id');
$materials = array_column(all('SELECT id,name FROM recycling_materials ORDER BY name'), 'name', 'id');
$layout = 'app';
$libs = ['map'];
$title = 'Recycling';
require __DIR__ . '/../includes/header.php';
echo app_head('Recycling centers', 'Log what you recycle and suggest centers we are missing.', '<a class="btn btn-soft" href="' . url('recycling-centers.php') . '">Browse directory</a><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#center">Suggest a center</button>'); ?>
<div class="row g-4"><div class="col-xl-4"><div class="panel"><h2>Log a contribution</h2><?= form_open('actions/contribution-create.php') . field('center_id', 'Center', ['type' => 'select', 'options' => ['' => 'Choose one'] + $centers]) . field('material_id', 'Material', ['type' => 'select', 'options' => ['' => 'Choose one'] + $materials]) . field('weight_kg', 'Approximate weight (kg)', ['type' => 'number', 'attrs' => 'min="0.1" max="1000" step="0.1"']) . field('contributed_on', 'Date', ['type' => 'date', 'value' => date('Y-m-d'), 'attrs' => 'max="' . date('Y-m-d') . '" min="' . date('Y-m-d', strtotime('-60 days')) . '"']) . submit('Send for review') ?></form></div></div>
<div class="col-xl-8" id="results"><?php if ($rows): ?><div class="table-x"><table><thead><tr><th>Center</th><th>Material</th><th>Weight</th><th>Date</th><th>Status</th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['center']) ?></td><td><?= e($r['material']) ?></td><td><?= e((float) $r['weight_kg']) ?> kg</td><td><?= e(day($r['contributed_on'])) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach ?></tbody></table></div><?php else: echo empty_state('bi-recycle', 'No contributions yet', 'Each verified contribution earns ' . POINTS['recycling_verified'] . ' points.'); endif ?>
<?php if ($mine): ?><div class="panel mt-4"><h2>Centers you suggested</h2><ul class="feed"><?php foreach ($mine as $m): ?><li><?= icon('bi-geo-alt') ?><div><?= e($m['name']) ?><small><?= e($m['city']) ?></small></div><span class="end"><?= badge($m['status']) ?></span></li><?php endforeach ?></ul></div><?php endif ?></div></div>
<?= modal_open('center', 'Suggest a center', 'actions/center-save.php', 'modal-lg');
require ROOT . '/includes/views/center-fields.php';
echo modal_close('Send for review');
require __DIR__ . '/../includes/footer.php';
