<?php
require __DIR__ . '/includes/init.php';
$title = 'Environmental reports';
$list = list_reports();
require __DIR__ . '/includes/header.php';
echo page_hero('Environmental reports', 'Problems spotted by the community, and what is being done about them.', 'river.jpg', '<a class="btn btn-lime" href="' . url('user/submit-report.php') . '">Report an issue</a>'); ?>
<section class="section pt-5"><div class="container">
  <form class="filters js-filter" data-api="<?= url('api/reports.php') ?>" role="search">
    <input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search by title, place or tracking ID" aria-label="Search reports">
    <?= area_select() ?>
    <select class="form-select" name="category" aria-label="Category"><?php foreach (category_options('All categories') as $k => $t): ?><option value="<?= $k ?>"<?= (string) $k === get_str('category') ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select>
    <select class="form-select" name="status" aria-label="Status"><?php foreach (opts(array_slice(REPORT_STATUSES, 0, 5), 'Any status') as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('status') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
    <select class="form-select" name="sort" aria-label="Sort"><option value="">Newest first</option><option value="oldest"<?= get_str('sort') === 'oldest' ? ' selected' : '' ?>>Oldest first</option></select>
    <noscript><button class="btn btn-primary">Apply</button></noscript>
  </form>
  <div id="results"><?= $list['html'] ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
