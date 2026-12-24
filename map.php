<?php
require __DIR__ . '/includes/init.php';
$title = 'Environmental map';
$libs = ['map'];
require __DIR__ . '/includes/header.php'; ?>
<section class="section pt-5"><div class="container">
  <div class="section-head mb-4"><div><h1>Environmental map</h1><p>Reports, campaigns and recycling centers across Pakistan and worldwide.</p></div></div>
  <div class="filters">
    <form class="js-map-search d-flex gap-2" role="search"><input class="form-control" type="search" placeholder="Go to a place" aria-label="Go to a place"><button class="btn btn-primary">Go</button></form>
    <form class="js-map-filter d-contents" style="display:contents"><?= area_select('Area', 'Pakistan') ?><select class="form-select" name="kind" aria-label="Show"><option value="">Everything</option><option value="report">Reports</option><option value="campaign">Campaigns</option><option value="center">Recycling centers</option></select><select class="form-select" name="category" aria-label="Report category"><?php foreach (category_options('All categories') as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach ?></select></form>
    <button type="button" class="btn btn-soft js-map-locate"><?= icon('bi-crosshair') ?> Near me</button>
  </div>
  <div class="legend"><span class="tag tag-wait"><?= icon('bi-exclamation-lg') ?>Report</span><span class="tag tag-good"><?= icon('bi-calendar-event') ?>Campaign</span><span class="tag tag-info"><?= icon('bi-recycle') ?>Recycling center</span><span class="js-map-count text-secondary" role="status"></span></div>
  <div id="map" class="map-big"></div>
  <p class="form-text mt-3">Reports are community-submitted and shown at an approximate position, within about one kilometre. Unverified reports are labelled. Your own location is used only to move the map and is never stored.</p>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
