<?php
require __DIR__ . '/../includes/init.php';
$u = require_login(...STAFF);
[$w, $p] = report_where(['q' => get_str('q'), 'category' => get_int('category'), 'status' => get_str('status'), 'priority' => get_str('priority')], [area_where('r')[0] => area_where('r')[1]]);
$res = paged(REPORT_SELECT, 'environmental_reports r', $w, $p, "FIELD(r.status,'Pending','Under Review','Assigned','In Progress','Resolved','Rejected'), r.created_at DESC", 10);
$people = [];
foreach (assignees() as $a) {
    $people[$a['id']] = $a['organization_name'] ?: "$a[name] (moderator)";
}
$layout = 'app';
$title = 'Environmental reports';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Review, verify and assign reports.', $u['role'] === 'admin' ? '<a class="btn btn-soft" href="' . url('api/export.php?type=reports') . '">' . icon('bi-download') . ' Download CSV</a>' : ''); ?>
<form class="filters js-filter"><input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search by title, place or tracking ID" aria-label="Search reports"><?= area_select() ?><?php foreach ([['category', category_options('All categories', true), 'Category'], ['status', opts(REPORT_STATUSES, 'Any status'), 'Status'], ['priority', opts(PRIORITIES, 'Any priority'), 'Priority']] as [$n, $o, $l]): ?><select class="form-select" name="<?= $n ?>" aria-label="<?= $l ?>"><?php foreach ($o as $k => $t): ?><option value="<?= $k ?>"<?= (string) $k === get_str($n) ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select><?php endforeach ?></form>
<div id="results"><p class="count"><?= plural($res['total'], 'report') ?></p><?php if (!$res['rows']): echo empty_state('bi-search', 'No reports match', 'Change the filters to see more.'); else: ?><div class="table-x"><table><thead><tr><th>Report</th><th>Reporter</th><th>Priority</th><th>Status</th><th>Handled by</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody><?php foreach ($res['rows'] as $r): ?>
<tr><td><a href="<?= url('report-details.php?id=' . $r['tracking_id']) ?>"><b><?= e($r['title']) ?></b></a><small><?= e("$r[tracking_id] · $r[category] · " . place($r)) ?></small></td><td><?= e($r['reporter'] ?? 'Former member') ?><small><?= e(day($r['created_at'])) ?></small></td><td><?= badge($r['priority']) ?></td><td><?= badge($r['status']) ?></td><td><?= e($r['assignee_org'] ?: $r['assignee'] ?: '—') ?></td><td><div class="row-actions"><?= (int) $r['user_id'] === uid() ? '<span class="tag tag-mute">Your report</span>' : edit_button('status', ['id' => $r['id'], 'assigned_to' => $r['assigned_to'], 'current' => $r['status']], 'Update') ?><?= $u['role'] === 'admin' ? action_button('actions/report-delete.php', ['id' => $r['id']], 'Delete', 'btn-danger-soft btn-sm', 'This report, its photos and its history will be permanently deleted.') : '' ?></div></td></tr><?php endforeach ?></tbody></table></div><?= pagination($res); endif ?></div>
<?= modal_open('status', 'Update report', 'actions/report-update-status.php') ?><p>Current status: <b class="js-current"></b></p>
<div data-flow="<?= e(json_encode(REPORT_FLOW)) ?>"><?= field('status', 'New status', ['type' => 'select', 'options' => opts(REPORT_STATUSES)]) ?></div><div class="js-assign"><?= field('assigned_to', 'Assign to', ['type' => 'select', 'required' => false, 'options' => ['' => 'Choose who will handle it'] + $people]) ?></div><?= field('note', 'Note', ['type' => 'textarea', 'rows' => 3, 'required' => false, 'attrs' => 'maxlength="500"', 'hint' => 'Shown publicly in the status history and sent to the reporter. Required when rejecting.']) . modal_close('Update report') ?>
<?php require __DIR__ . '/../includes/footer.php';
