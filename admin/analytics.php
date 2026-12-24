<?php
require __DIR__ . '/../includes/init.php';
require_login(...STAFF);
$layout = 'app';
$libs = ['charts'];
$title = 'Analytics';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Live figures from the database. The category filter applies to report charts.'); ?>
<form class="filters js-chart-filter"><label class="form-label mb-0">From<input class="form-control mt-1" type="date" name="from" value="<?= date('Y-m-01', strtotime('first day of -7 months')) ?>"></label><label class="form-label mb-0">To<input class="form-control mt-1" type="date" name="to" value="<?= date('Y-m-d') ?>"></label><label class="form-label mb-0">Category<select class="form-select mt-1" name="category"><?php foreach (category_options('All categories', true) as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach ?></select></label></form>
<div class="row g-4"><?php foreach ([['by_category', 'hbar', 'Reports by category'], ['monthly', 'line', 'Reports per month'], ['by_status', 'doughnut', 'Reports by status'], ['by_province', 'hbar', 'Pakistan reports by province'], ['by_city', 'hbar', 'Reports by city (top 10)'], ['participation', 'hbar', 'Volunteers per campaign (top 10)'], ['registrations', 'line', 'New accounts per month']] as [$k, $kind, $t]): ?>
<div class="col-xl-6"><div class="panel h-100"><h2><?= $t ?></h2><div class="chart-box" data-chart="<?= $k ?>" data-kind="<?= $kind ?>" data-name="<?= $t ?>"><div class="skel h-100 m-0"></div></div></div></div><?php endforeach ?></div>
<?php require __DIR__ . '/../includes/footer.php';
