<?php
require __DIR__ . '/includes/init.php';
$title = 'Recycling centers';
$list = list_centers();
$materials = array_column(all('SELECT id,name FROM recycling_materials ORDER BY name'), 'name', 'id');
$libs = ['map'];
require __DIR__ . '/includes/header.php';
echo page_hero('Recycling centers', 'Find where to take each material, and when it is open.', 'colour-bins.jpg', '<a class="btn btn-lime" href="' . url('user/recycling.php') . '">Suggest a center</a>'); ?>
<section class="section pt-5"><div class="container">
  <form class="filters js-filter" data-api="<?= url('api/centers.php') ?>" role="search">
    <input class="form-control" type="search" name="q" value="<?= e(get_str('q')) ?>" placeholder="Search by name, city or country" aria-label="Search centers">
    <?= area_select() ?>
    <select class="form-select" name="material" aria-label="Material"><option value="">All materials</option><?php foreach ($materials as $k => $t): ?><option value="<?= $k ?>"<?= $k === get_int('material') ? ' selected' : '' ?>><?= e($t) ?></option><?php endforeach ?></select>
    <noscript><button class="btn btn-primary">Apply</button></noscript>
  </form>
  <form class="js-map-filter" hidden><input name="kind" value="center"><input name="area" value="<?= e(get_str('area')) ?>"><input name="q" value="<?= e(get_str('q')) ?>"><input name="material" value="<?= get_int('material') ?: '' ?>"></form>
  <div id="map" class="map-big mb-5" style="height:400px" data-follow="1"></div>
  <div id="results"><?= $list['html'] ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
