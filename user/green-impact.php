<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$id = (int) $u['id'];
$pts = points_of($id);
$lvl = level_for($pts);
$log = all('SELECT * FROM point_transactions WHERE user_id=? ORDER BY created_at DESC, id DESC LIMIT 30', [$id]);
$top = all("SELECT u.id,u.name,u.avatar,u.country,p.total_points FROM user_points p JOIN users u ON u.id=p.user_id WHERE u.status='active' AND u.role='user' AND u.show_on_leaderboard=1 AND p.total_points>0 ORDER BY p.total_points DESC, u.id LIMIT 10");
$ico = ['report_verified' => 'bi-megaphone', 'campaign_joined' => 'bi-calendar-check', 'cleanup_completed' => 'bi-people', 'recycling_verified' => 'bi-recycle'];
$layout = 'app';
$title = 'Green impact';
require __DIR__ . '/../includes/header.php'; ?>
<section class="welcome"><div><h1><?= icon($lvl['icon']) ?> <?= $lvl['name'] ?></h1><p>Points come only from activity that our team or an organizer has confirmed.<br>They recognize participation and do not measure environmental outcomes.</p></div><div class="score"><strong data-count="<?= $pts ?>"><?= $pts ?></strong> points<?= progress($lvl['progress'], 'Progress to next level') ?><small><?= $lvl['next'] ? ($lvl['next'][1] - $pts) . ' points to ' . $lvl['next'][0] : 'You have reached the highest level' ?></small></div></section>
<div class="panel mb-4"><h2>Levels</h2><div class="badges"><?php foreach (LEVELS as $i => [$n, $min, $ic]): ?><div class="badge-x<?= $i <= $lvl['index'] ? ' on' : '' ?>"><?= icon($ic) ?><b><?= $n ?></b><small><?= $min ? "From $min points" : 'Starting level' ?></small></div><?php endforeach ?></div></div>
<div class="panel mb-4"><h2>Badges</h2><div class="badges"><?php foreach (badges($id) as $b): ?><div class="badge-x<?= $b['earned'] ? ' on' : '' ?>"><?= icon($b['icon']) ?><b><?= $b['name'] ?></b><small><?= $b['text'] ?></small><small><?= min($b['have'], $b['need']) ?> of <?= $b['need'] ?></small></div><?php endforeach ?></div></div>
<div class="row g-4"><div class="col-xl-7"><div class="panel h-100"><h2>Point history</h2><?php if ($log): ?><ul class="feed"><?php foreach ($log as $t): ?><li><?= icon($ico[$t['activity']]) ?><div><?= e($t['description']) ?><small><?= e(day($t['created_at'])) ?></small></div><span class="end">+<?= $t['points'] ?></span></li><?php endforeach ?></ul><?php else: ?><p class="text-secondary mb-0">Earn <?= POINTS['report_verified'] ?> points for a verified report, <?= POINTS['campaign_joined'] ?> for joining a campaign, <?= POINTS['cleanup_completed'] ?> for completing one and <?= POINTS['recycling_verified'] ?> for verified recycling.</p><?php endif ?></div></div>
<div class="col-xl-5"><div class="panel h-100"><h2>Leaderboard</h2><ul class="feed"><?php foreach ($top as $i => $t): ?><li><b style="min-width:22px"><?= $i + 1 ?></b><?= avatar($t) ?><div><?= e($t['name']) ?><?= (int) $t['id'] === $id ? ' <span class="tag tag-good">You</span>' : '' ?><small><?= e(level_for((int) $t['total_points'])['name'] . ($t['country'] ? ", $t[country]" : '')) ?></small></div><span class="end"><?= $t['total_points'] ?></span></li><?php endforeach ?></ul><p class="form-text mb-0">You can hide yourself from this list in <a href="<?= url('user/settings.php') ?>">settings</a>.</p></div></div></div>
<?php require __DIR__ . '/../includes/footer.php';
