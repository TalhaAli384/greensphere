<?php
require __DIR__ . '/includes/init.php';
$c = one(CAMPAIGN_SELECT . ' WHERE c.id=?', [get_int('id')]) ?? abort(404);
$owner = uid() && uid() === (int) $c['created_by'];
if (in_array($c['status'], ['Pending', 'Cancelled'], true) && !$owner && !is_staff()) {
    abort(404);
}
$me = uid() ? one("SELECT * FROM campaign_participants WHERE campaign_id=? AND user_id=? AND status='Registered'", [$c['id'], uid()]) : null;
$left = max(0, $c['participant_limit'] - $c['joined']);
$title = $c['title'];
$desc = excerpt($c['description'], 150);
$libs = $c['latitude'] !== null ? ['map'] : [];
require __DIR__ . '/includes/header.php'; ?>
<section class="section pt-5"><div class="container">
  <p><a class="more" href="<?= url('campaigns.php') ?>"><?= icon('bi-arrow-left') ?> All campaigns</a></p>
  <div class="row g-5">
    <div class="col-lg-8">
      <div class="tags mb-3"><?= badge(campaign_phase($c)) ?><span class="tag tag-mute"><?= e($c['type']) ?></span></div>
      <h1><?= e($c['title']) ?></h1><p class="text-secondary">Organized by <?= e($c['organizer'] ?? 'GreenSphere') ?></p>
      <img class="cover my-3" src="<?= img($c['image'], 'seedling.jpg') ?>" alt="">
      <div class="prose"><?= rich_text($c['description']) ?></div>
      <?php if ($c['status'] === 'Completed' && $c['completion_summary']): ?><div class="panel mt-4"><h2><?= icon('bi-flag') ?> How it went</h2><p class="mb-0"><?= nl2br(e($c['completion_summary'])) ?></p></div><?php endif ?>
    </div>
    <div class="col-lg-4">
      <div class="panel"><div class="goal"><span><b><?= number_format((int) $c['goal_current']) ?></b> of <?= number_format((int) $c['goal_target']) ?> <?= e($c['goal_label']) ?></span><span><?= goal_percent($c) ?>%</span></div><?= progress(goal_percent($c), 'Campaign goal') ?>
        <dl class="kv my-4"><dt>Starts</dt><dd><?= e(day($c['start_date'])) ?></dd><dt>Ends</dt><dd><?= e(day($c['end_date'])) ?></dd><dt>Where</dt><dd><?= e($c['venue'] . ', ' . place($c, true)) ?></dd><dt>Volunteers</dt><dd><?= $c['joined'] ?> of <?= $c['participant_limit'] ?></dd></dl>
        <?php if ($me): ?>
          <p class="mb-3"><?= badge('Registered') ?> <?= $me['attendance'] === 'Pending' ? '' : badge($me['attendance']) ?></p>
          <?php if ($me['attendance'] === 'Pending' && $c['status'] === 'Active' && date('Y-m-d') <= $c['end_date']): ?><?= action_button('actions/campaign-leave.php', ['id' => $c['id']], 'Leave campaign', 'btn-soft w-100', 'Your place will be given to someone else and the points for joining will be removed.') ?><?php endif ?>
        <?php elseif ($owner): ?><p class="mb-0">You organize this campaign.</p>
        <?php elseif (campaign_open($c)): ?>
          <?= uid() ? action_button('actions/campaign-join.php', ['id' => $c['id']], 'Join this campaign', 'btn-primary btn-lg w-100') : '<a class="btn btn-primary btn-lg w-100" href="' . e(url('auth/login.php?next=' . rawurlencode('campaign-details.php?id=' . $c['id']))) . '">Sign in to join</a>' ?>
          <p class="form-text text-center mt-2 mb-0"><?= plural($left, 'place') ?> left. Joining earns <?= POINTS['campaign_joined'] ?> points.</p>
        <?php else: ?><p class="mb-0"><b>Registration is closed.</b> <?= $c['status'] === 'Active' && $left === 0 ? 'All places are taken.' : 'This campaign is no longer accepting volunteers.' ?></p><?php endif ?>
      </div>
      <?php if ($c['latitude'] !== null): ?><div class="panel"><h2>Meeting point</h2><div class="map-small" data-point="<?= "$c[latitude],$c[longitude],campaign,0" ?>"></div></div><?php endif ?>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
