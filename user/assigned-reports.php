<?php
require __DIR__ . '/../includes/init.php';
$u = require_login('organization','moderator','admin');
[$w, $p] = report_where(['q' => get_str('q'), 'status' => get_str('status')], ['r.assigned_to=?' => [$u['id']]]);
$res = paged(REPORT_SELECT, 'environmental_reports r', $w, $p, 'r.created_at DESC', 10);
$layout = 'app';
$title = 'Assigned reports';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Reports our team has verified and passed to you.', '<a class="btn btn-primary" href="' . url('user/submit-report.php') . '">' . icon('bi-plus-lg') . ' Submit report</a>'); ?>
<form class="filters js-filter"><input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search by title, place or tracking ID" aria-label="Search reports"><select class="form-select" name="status" aria-label="Status"><?php foreach (opts(REPORT_STATUSES, 'Any status') as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('status') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></form>
<div id="results"><?php if ($res['rows']) { require ROOT . '/includes/views/my-report-table.php'; } else { echo empty_state('bi-megaphone', 'Nothing assigned', 'Reports assigned to you will appear here.'); } ?></div>
<?php require __DIR__ . '/../includes/footer.php';
