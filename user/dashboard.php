<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$id = (int) $u['id'];
$s = user_stats($id);
$lvl = level_for($s['points']);
$recent = all("SELECT * FROM (SELECT 'bi-megaphone' icon, CONCAT('Reported: ',title) t, created_at d, CONCAT('report-details.php?id=',tracking_id) l FROM environmental_reports WHERE user_id=?
  UNION ALL SELECT 'bi-calendar-check', CONCAT('Joined: ',c.title), p.joined_at, CONCAT('campaign-details.php?id=',c.id) FROM campaign_participants p JOIN campaigns c ON c.id=p.campaign_id WHERE p.user_id=? AND p.status='Registered'
  UNION ALL SELECT 'bi-recycle', CONCAT('Recycled ',m.name,' (',x.status,')'), x.created_at, 'user/recycling.php' FROM recycling_contributions x JOIN recycling_materials m ON m.id=x.material_id WHERE x.user_id=?) a ORDER BY d DESC LIMIT 6", [$id, $id, $id]);
$notes = all('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC, id DESC LIMIT 4', [$id]);
$layout = 'app';
$libs = ['charts'];
$title = 'Dashboard';
require __DIR__ . '/../includes/header.php'; ?>
<section class="welcome"><div class="d-flex gap-3 align-items-center"><?= avatar($u, 'avatar-lg') ?><div><h1>Hello, <?= e(explode(' ', $u['name'])[0]) ?></h1><p><?= e($u['organization_name'] ?: place($u, true)) ?><br>Member since <?= e(day($u['created_at'], 'F Y')) ?></p></div></div>
<div class="score"><strong data-count="<?= $s['points'] ?>" data-stat="points"><?= $s['points'] ?></strong> green points<?= progress($lvl['progress'], 'Progress to next level') ?><small><?= icon($lvl['icon']) ?> <?= $lvl['name'] ?><?= $lvl['next'] ? ', ' . ($lvl['next'][1] - $s['points']) . ' points to ' . $lvl['next'][0] : '' ?></small></div></section>
<div class="stats"><?= stat_card('bi-megaphone', 'Submitted reports', $s['reports'], 'reports', 'user/reports.php') . stat_card('bi-check2-circle', 'Resolved reports', $s['resolved'], 'resolved', 'user/reports.php?status=Resolved') . stat_card('bi-calendar-check', 'Joined campaigns', $s['campaigns'], 'campaigns', 'user/campaigns.php') . stat_card('bi-people', 'Campaigns attended', $s['attended'], 'attended', 'user/campaigns.php') ?></div>
<div class="row g-4"><div class="col-xl-8">
  <div class="panel"><h2>Monthly activity</h2><div class="chart-box" data-chart="my_activity" data-kind="bar" data-name="Activities per month"><div class="skel h-100 m-0"></div></div></div>
  <div class="panel"><h2>Achievement badges</h2><div class="badges"><?php foreach (badges($id) as $b): ?><div class="badge-x<?= $b['earned'] ? ' on' : '' ?>"><?= icon($b['icon']) ?><b><?= $b['name'] ?></b><small><?= $b['earned'] ? 'Earned' : $b['text'] ?></small></div><?php endforeach ?></div></div>
</div><div class="col-xl-4">
  <div class="panel"><h2>Quick actions</h2><div class="d-grid gap-2"><a class="btn btn-primary" href="<?= url('user/submit-report.php') ?>"><?= icon('bi-plus-lg') ?> Submit a report</a><a class="btn btn-soft" href="<?= url('campaigns.php') ?>">Find a campaign</a></div></div>
  <div class="panel"><h2>Notifications</h2><?php if ($notes): ?><ul class="feed"><?php foreach ($notes as $n): ?><li><?= icon($n['icon']) ?><div><b><?= e($n['title']) ?></b><small><?= e(ago($n['created_at'])) ?></small></div></li><?php endforeach ?></ul><a class="more" href="<?= url('user/notifications.php') ?>">See all <?= icon('bi-arrow-right') ?></a><?php else: ?><p class="mb-0 text-secondary">Nothing new.</p><?php endif ?></div>
  <div class="panel"><h2>Recent activity</h2><?php if ($recent): ?><ul class="feed"><?php foreach ($recent as $a): ?><li><?= icon($a['icon']) ?><div><a href="<?= e(url($a['l'])) ?>"><?= e($a['t']) ?></a><small><?= e(ago($a['d'])) ?></small></div></li><?php endforeach ?></ul><?php else: ?><p class="mb-0 text-secondary">Your reports, campaigns and recycling will appear here.</p><?php endif ?></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php';
