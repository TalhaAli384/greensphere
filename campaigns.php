<?php
require __DIR__ . '/includes/init.php';
$title = 'Environmental campaigns';
$list = list_campaigns();
require __DIR__ . '/includes/header.php';
echo page_hero('Environmental campaigns', 'Find something worth doing near you, and reserve your place.', 'volunteers-boxes.jpg'); ?>
<section class="section pt-5"><div class="container">
  <form class="filters js-filter" data-api="<?= url('api/campaigns.php') ?>" role="search">
    <input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search by name or place" aria-label="Search campaigns">
    <?= area_select() ?>
    <select class="form-select" name="type" aria-label="Type"><?php foreach (opts(CAMPAIGN_TYPES, 'All types') as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('type') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
    <select class="form-select" name="phase" aria-label="Date"><?php foreach (['' => 'Any time', 'ongoing' => 'Happening now', 'upcoming' => 'Upcoming', 'completed' => 'Completed'] as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('phase') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
    <noscript><button class="btn btn-primary">Apply</button></noscript>
  </form>
  <div id="results"><?= $list['html'] ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
