<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
[$w, $p] = report_where(['q' => get_str('q'), 'status' => get_str('status')], ['r.user_id=?' => [$u['id']]]);
$res = paged(REPORT_SELECT, 'environmental_reports r', $w, $p, 'r.created_at DESC', 10);
$layout = 'app';
$title = 'My reports';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Follow each report from submission to resolution.', '<a class="btn btn-primary" href="' . url('user/submit-report.php') . '">' . icon('bi-plus-lg') . ' Submit report</a>'); ?>
<form class="filters js-filter"><input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search by title, place or tracking ID" aria-label="Search reports"><select class="form-select" name="status" aria-label="Status"><?php foreach (opts(REPORT_STATUSES, 'Any status') as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('status') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></form>
<div id="results"><?php if ($res['rows']) { require ROOT . '/includes/views/my-report-table.php'; } else { echo empty_state('bi-megaphone', 'No reports yet', 'When you notice a problem, submit it here.'); } ?></div>
<?php require __DIR__ . '/../includes/footer.php';
