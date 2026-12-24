<?php
require __DIR__ . '/includes/init.php';
$r = one(REPORT_SELECT . ' WHERE r.tracking_id=?', [strtoupper(get_str('id'))]) ?? abort(404);
$private = can_see_private($r);
if ($r['status'] === 'Rejected' && !$private) {
    abort(404);
}
$images = $r['is_verified'] || $private ? all('SELECT * FROM report_images WHERE report_id=? ORDER BY id', [$r['id']]) : [];
$history = all('SELECT h.*, u.name, u.role FROM report_status_history h LEFT JOIN users u ON u.id=h.changed_by WHERE h.report_id=? ORDER BY h.created_at DESC, h.id DESC', [$r['id']]);
$mine = uid() && uid() === (int) $r['user_id'];
$is_assignee = uid() && uid() === (int) $r['assigned_to'];
$title = $r['title'];
$desc = excerpt($r['description'], 150);
$libs = $r['latitude'] !== null ? ['map'] : [];
require __DIR__ . '/includes/header.php'; ?>
<section class="section pt-5"><div class="container">
  <p><a class="more" href="<?= url('reports.php') ?>"><?= icon('bi-arrow-left') ?> All reports</a></p>
  <?php if (!$r['is_verified']): ?><div class="note"><?= icon('bi-info-circle') ?><span>This is community-submitted information that has not been verified yet.<?= $images || $private ? '' : ' Any photos appear after review.' ?></span></div><?php endif ?>
  <div class="row g-5">
    <div class="col-lg-8">
      <div class="tags mb-3"><?= badge($r['status']) ?><?= $r['is_verified'] ? badge('Verified') : '<span class="tag tag-mute">Unverified</span>' ?><span class="tag tag-mute"><?= icon($r['category_icon']) . e($r['category']) ?></span></div>
      <h1><?= e($r['title']) ?></h1>
      <?php foreach ($images as $i): ?><img class="cover my-3" src="<?= img($i['file_path']) ?>" alt="Photo submitted with this report"><?php endforeach ?>
      <?php if (!$images && isset(CATEGORY_IMAGES[(int) $r['category_id']])): ?><figure class="my-3"><img class="cover" src="<?= img('assets/images/' . CATEGORY_IMAGES[(int) $r['category_id']]) ?>" alt=""><figcaption class="form-text">Example photo for <?= e(strtolower($r['category'])) ?>. It does not show this location.</figcaption></figure><?php endif ?>
      <div class="prose mt-3"><p><?= nl2br(e($r['description'])) ?></p></div>
      <h2 class="h4 mt-5 mb-4">Status history</h2>
      <ol class="timeline"><?php foreach ($history as $h): ?><li><b><?= e($h['new_status']) ?></b><small><?= e(day($h['created_at'], 'j M Y, H:i')) ?> PKT<?= $h['name'] && $h['old_status'] ? ', by ' . ($private ? e($h['name']) : ($h['role'] === 'organization' ? 'the assigned organization' : 'the GreenSphere team')) : '' ?></small><?= $h['note'] ? '<p>' . e($h['note']) . '</p>' : '' ?></li><?php endforeach ?></ol>
    </div>
    <div class="col-lg-4">
      <div class="panel"><h2>Report details</h2><dl class="kv"><dt>Tracking ID</dt><dd><b><?= e($r['tracking_id']) ?></b></dd><dt>Priority</dt><dd><?= badge($r['priority']) ?></dd><dt>Location</dt><dd><?= e(place($r, true)) ?></dd><dt>Reported</dt><dd><?= e(day($r['created_at'])) ?></dd><dt>Reported by</dt><dd><?= e($r['reporter'] ? ($private ? $r['reporter'] : explode(' ', $r['reporter'])[0]) : 'Former member') ?></dd><?php if ($r['assigned_to']): ?><dt>Handled by</dt><dd><?= e($r['assignee_org'] ?: 'GreenSphere team') ?></dd><?php endif ?><?php if ($r['resolved_at']): ?><dt>Resolved</dt><dd><?= e(day($r['resolved_at'])) ?></dd><?php endif ?><?php if ($private && $r['address']): ?><dt>Address</dt><dd><?= e($r['address']) ?></dd><?php endif ?></dl></div>
      <?php if ($r['latitude'] !== null): ?>
      <div class="panel"><h2>Location</h2><div class="map-small" data-point="<?= $private ? "$r[latitude],$r[longitude],report,0" : blur($r['latitude']) . ',' . blur($r['longitude']) . ',report,1' ?>"></div><p class="form-text mb-0 mt-2"><?= $private ? 'Exact position. The public sees an approximate area.' : 'Approximate area, shown to protect privacy.' ?></p></div>
      <?php endif ?>
      <?php if ($is_assignee && !is_staff() && in_array($r['status'], ['Assigned', 'In Progress'], true)): ?>
      <div class="panel"><h2>Update progress</h2><?= form_open('actions/report-update-status.php') ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><?= field('status', 'New status', ['type' => 'select', 'options' => $r['status'] === 'Assigned' ? ['In Progress' => 'In Progress'] : ['Resolved' => 'Resolved']]) . field('note', 'What was done?', ['type' => 'textarea', 'rows' => 3, 'attrs' => 'maxlength="500"']) . submit('Update report') ?></form></div>
      <?php endif ?>
      <?php if ($mine && $r['status'] === 'Pending'): ?><div class="panel"><h2>Your report</h2><div class="d-flex flex-wrap gap-2"><a class="btn btn-soft" href="<?= url('user/submit-report.php?edit=' . $r['id']) ?>"><?= icon('bi-pencil') ?> Edit</a><?= action_button('actions/report-delete.php', ['id' => $r['id']], 'Delete', 'btn-danger-soft', 'This report and its photos will be permanently deleted.', 'bi-trash') ?></div></div><?php endif ?>
      <?php if (is_staff()): ?><a class="btn btn-primary w-100 mt-4" href="<?= url('admin/reports.php?q=' . $r['tracking_id']) ?>">Manage this report</a><?php endif ?>
    </div>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
