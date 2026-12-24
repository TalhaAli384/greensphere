<?php
require __DIR__ . '/includes/init.php';
$title = 'Environmental awareness';
$list = list_articles();
$top = one("SELECT * FROM articles WHERE status='Published' AND is_featured=1 ORDER BY published_at DESC LIMIT 1");
require __DIR__ . '/includes/header.php';
echo page_hero('Learn', 'Clear, practical guides on waste, water, air and forests.', 'reef.jpg'); ?>
<section class="section pt-5"><div class="container">
  <?php if ($top): ?><article class="feature mb-5" data-aos="fade-up"><img src="<?= img($top['image'], 'hills.jpg') ?>" alt=""><div><h2><?= e($top['title']) ?></h2><p><?= e($top['excerpt']) ?></p><a class="btn btn-lime" href="<?= url('article-details.php?id=' . $top['id']) ?>">Read the guide</a></div></article><?php endif ?>
  <form class="filters js-filter" data-api="<?= url('api/articles.php') ?>" role="search">
    <input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search articles" aria-label="Search articles">
    <select class="form-select" name="category" aria-label="Topic"><?php foreach (opts(ARTICLE_CATEGORIES, 'All topics') as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_str('category') ? ' selected' : '' ?>><?= $t ?></option><?php endforeach ?></select>
    <noscript><button class="btn btn-primary">Apply</button></noscript>
  </form>
  <div id="results"><?= $list['html'] ?></div>
</div></section>
<section class="section section-soft"><div class="container"><h2 class="mb-5" data-aos="fade-up">Small habits worth keeping</h2><div class="tip-list" data-aos="fade-up">
  <?php foreach ([['Fix the drip', 'A dripping tap wastes water all day. A new washer is usually enough to stop it.'], ['Switch off at the wall', 'Many devices draw power on standby. Unplug chargers that are not in use.'], ['Plan before you shop', 'A list based on meals you will really cook is the simplest way to waste less food.'], ['Combine short trips', 'One longer walk or ride replaces several cold engine starts.'], ['Keep batteries out of the bin', 'Store used batteries in a dry box and take them to a collection point.'], ['Leave wild corners', 'An unmown patch gives insects food and shelter through the year.']] as [$t, $d]): ?><div><h3><?= $t ?></h3><p><?= $d ?></p></div><?php endforeach ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php';
