<?php
/** Attendance list for one campaign. */
$staff = basename(dirname($_SERVER['SCRIPT_NAME'])) === 'admin';
$list = all('SELECT id,title FROM campaigns' . ($staff ? '' : ' WHERE created_by=' . uid()) . ' ORDER BY start_date DESC');
$cid = get_int('campaign') ?: (int) ($list[0]['id'] ?? 0);
$c = $cid ? managed_campaign($cid) : null;
$rows = $c ? all("SELECT p.*, u.name, u.email, u.avatar, u.city, v.interest FROM campaign_participants p JOIN users u ON u.id=p.user_id LEFT JOIN volunteers v ON v.user_id=u.id WHERE p.campaign_id=? AND p.status='Registered' ORDER BY u.name", [$cid]) : [];
$can = $c && $c['start_date'] <= date('Y-m-d') && in_array($c['status'], ['Active', 'Completed'], true);
$layout = 'app';
$title = 'Campaign participants';
require ROOT . '/includes/header.php';
echo app_head($title, 'Record who attended. Volunteers earn completion points only when marked as attended.'); ?>
<form class="filters js-filter"><select class="form-select" name="campaign" aria-label="Campaign"><?php foreach ($list as $o): ?><option value="<?= $o['id'] ?>"<?= (int) $o['id'] === $cid ? ' selected' : '' ?>><?= e($o['title']) ?></option><?php endforeach ?></select></form>
<div id="results"><?php if (!$rows): echo empty_state('bi-people', 'No volunteers yet', 'People who join this campaign will be listed here.'); else: ?>
<?php if (!$can): ?><div class="note"><?= icon('bi-info-circle') ?><span>Attendance can be recorded once the campaign has started.</span></div><?php endif ?>
<p class="count"><?= plural(count($rows), 'volunteer') ?>, <?= count(array_filter($rows, static fn($r) => $r['attendance'] === 'Attended')) ?> attended</p>
<div class="table-x"><table><thead><tr><th>Volunteer</th><th>City</th><th>Joined</th><th>Attendance</th><th><span class="visually-hidden">Actions</span></th></tr></thead><tbody><?php foreach ($rows as $r): ?>
<tr><td><b><?= e($r['name']) ?></b><small><?= e($r['email']) ?></small></td><td><?= e($r['city'] ?? '—') ?></td><td><?= e(day($r['joined_at'])) ?></td><td><?= badge($r['attendance']) ?></td><td><div class="row-actions"><?php if ($can) { foreach (['Attended', 'Absent'] as $m) { if ($r['attendance'] !== $m) { echo action_button('actions/campaign-attendance.php', ['id' => $r['id'], 'attendance' => $m], $m, $m === 'Attended' ? 'btn-primary btn-sm' : 'btn-soft btn-sm'); } } } ?></div></td></tr><?php endforeach ?></tbody></table></div><?php endif ?></div>
<?php require ROOT . '/includes/footer.php';
