<?php
/** Campaign management table, used by staff (all) and organizations (their own). */
$staff = is_staff() && basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin';
$w = [$staff ? '1=1' : 'c.created_by=' . uid()];
$p = [];
if (($s = get_str('q')) !== '') {
    $w[] = '(c.title LIKE ? OR c.city LIKE ?)';
    array_push($p, like($s), like($s));
}
if (in_array(get_str('status'), ['Pending', 'Active', 'Completed', 'Cancelled'], true)) {
    $w[] = 'c.status=?';
    $p[] = get_str('status');
}
$res = paged(CAMPAIGN_SELECT, 'campaigns c', implode(' AND ', $w), $p, "c.status='Pending' DESC, c.start_date DESC", 10);
$layout = 'app';
$libs = ['map'];
$title = $staff ? 'Campaign management' : 'Manage campaigns';
require ROOT . '/includes/header.php';
echo app_head($title, $staff ? 'Approve, edit and complete campaigns.' : 'New campaigns go live after our team approves them.', '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#campaign">' . icon('bi-plus-lg') . ' New campaign</button>'); ?>
<form class="filters js-filter"><input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search campaigns" aria-label="Search campaigns"><select class="form-select" name="status" aria-label="Status"><?php foreach (opts(['Pending', 'Active', 'Completed', 'Cancelled'], 'Any status') as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('status') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select></form>
<div id="results"><?php if (!$res['rows']): echo empty_state('bi-calendar-x', 'No campaigns here', 'Create a campaign, or change the filters.'); else: ?>
<div class="table-x"><table><thead><tr><th>Campaign</th><th>Dates</th><th>Volunteers</th><th>Goal</th><th>Status</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody>
<?php foreach ($res['rows'] as $c): $id = (int) $c['id']; ?>
<tr><td><a href="<?= url("campaign-details.php?id=$id") ?>"><b><?= e($c['title']) ?></b></a><small><?= e($c['type'] . ', ' . place($c)) . ($staff ? ' · ' . e($c['organizer'] ?? 'Former member') : '') ?></small></td><td class="text-nowrap"><?= e(day($c['start_date'])) ?><small>to <?= e(day($c['end_date'])) ?></small></td><td><a href="<?= url(($staff ? 'admin' : 'user') . "/participants.php?campaign=$id") ?>"><?= $c['joined'] ?> of <?= $c['participant_limit'] ?></a></td><td style="min-width:130px"><?= progress(goal_percent($c), 'Goal') ?><small><?= $c['goal_current'] ?> of <?= $c['goal_target'] ?></small></td><td><?= badge(campaign_phase($c)) ?></td>
<td><div class="row-actions"><?php
    if ($staff && $c['status'] === 'Pending') {
        echo action_button('actions/campaign-status.php', ['id' => $id, 'do' => 'approve'], 'Approve', 'btn-primary btn-sm');
    }
    if ($c['status'] === 'Active' && $c['start_date'] <= date('Y-m-d')) {
        echo edit_button('progress', ['id' => $id, 'goal_current' => $c['goal_current']], 'Progress') . edit_button('complete', ['id' => $id, 'goal_current' => $c['goal_current']], 'Complete');
    }
    if (in_array($c['status'], ['Pending', 'Active'], true) || $staff) {
        echo edit_button('campaign', array_intersect_key($c, array_flip(['id', 'title', 'type', 'description', 'start_date', 'end_date', 'country', 'province', 'city', 'venue', 'latitude', 'longitude', 'participant_limit', 'goal_label', 'goal_target'])));
    }
    if (in_array($c['status'], ['Pending', 'Active'], true)) {
        echo action_button('actions/campaign-status.php', ['id' => $id, 'do' => 'cancel'], 'Cancel', 'btn-danger-soft btn-sm', 'Volunteers will be notified and their joining points removed. This cannot be undone.');
    }
    if (!$c['joined']) {
        echo action_button('actions/admin-delete.php', ['id' => $id, 'type' => 'campaign'], 'Delete', 'btn-danger-soft btn-sm', 'This campaign will be permanently deleted.');
    } ?></div></td></tr>
<?php endforeach ?></tbody></table></div><?= pagination($res); endif ?></div>
<?= modal_open('campaign', 'Campaign details', 'actions/campaign-save.php', 'modal-lg') . field('title', 'Title', ['attrs' => 'minlength="5" maxlength="150"']) ?>
<div class="row g-3"><div class="col-md-6"><?= field('type', 'Type', ['type' => 'select', 'options' => opts(CAMPAIGN_TYPES, 'Choose one')]) ?></div><div class="col-md-6"><?= field('participant_limit', 'Volunteer limit', ['type' => 'number', 'attrs' => 'min="1" max="10000"']) ?></div></div>
<?= field('description', 'Description', ['type' => 'textarea', 'rows' => 6, 'attrs' => 'minlength="30" maxlength="5000"', 'hint' => 'Say what volunteers will do and what you provide.']) ?>
<div class="row g-3"><div class="col-md-6"><?= field('start_date', 'Start date', ['type' => 'date']) ?></div><div class="col-md-6"><?= field('end_date', 'End date', ['type' => 'date']) ?></div><div class="col-md-6 mt-0"><?= field('goal_target', 'Goal', ['type' => 'number', 'attrs' => 'min="1" max="1000000"']) ?></div><div class="col-md-6 mt-0"><?= field('goal_label', 'What you are counting', ['placeholder' => 'trees planted', 'attrs' => 'minlength="3" maxlength="80"']) ?></div></div>
<?= place_fields() ?>
<?= field('venue', 'Meeting point', ['attrs' => 'minlength="3" maxlength="255"', 'hint' => 'Shown publicly.']) . location_picker() . image_field('image', 'Cover photo') . modal_close('Save campaign') ?>
<?= modal_open('progress', 'Record progress', 'actions/campaign-status.php') ?><input type="hidden" name="do" value="progress"><?= field('goal_current', 'Total so far', ['type' => 'number', 'attrs' => 'min="0" max="1000000"']) . modal_close() ?>
<?= modal_open('complete', 'Complete campaign', 'actions/campaign-status.php') ?><input type="hidden" name="do" value="complete"><?= field('goal_current', 'Final total', ['type' => 'number', 'attrs' => 'min="0" max="1000000"']) . field('completion_summary', 'What was achieved?', ['type' => 'textarea', 'attrs' => 'minlength="20" maxlength="1000"', 'hint' => 'Shown publicly on the campaign page.']) . modal_close('Mark as completed') ?>
<?php require ROOT . '/includes/footer.php';
