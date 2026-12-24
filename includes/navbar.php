<?php
$here = basename($_SERVER['SCRIPT_NAME']);
$links = ['index.php' => 'Home', 'reports.php' => 'Reports', 'campaigns.php' => 'Campaigns', 'map.php' => 'Map', 'recycling-centers.php' => 'Recycling', 'articles.php' => 'Learn', 'about.php' => 'About'];
$parent = ['report-details.php' => 'reports.php', 'campaign-details.php' => 'campaigns.php', 'article-details.php' => 'articles.php'][$here] ?? $here;
?>
<nav class="navbar navbar-expand-lg site-nav" aria-label="Main">
  <div class="container">
    <a class="brand" href="<?= url('index.php') ?>"><img src="<?= asset('icons/logo.svg') ?>" alt="" width="34" height="34">GreenSphere</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Open menu"><?= icon('bi-list') ?></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav mx-auto">
        <?php foreach ($links as $file => $text): ?>
        <li class="nav-item"><a class="nav-link<?= $parent === $file ? ' active' : '' ?>" href="<?= url($file) ?>"<?= $parent === $file ? ' aria-current="page"' : '' ?>><?= $text ?></a></li>
        <?php endforeach ?>
      </ul>
      <div class="nav-cta">
        <?php if (user()): ?>
        <a class="btn btn-primary" href="<?= url(home_for(user())) ?>"><?= icon('bi-grid') ?> Dashboard</a>
        <?php else: ?>
        <a class="btn btn-ghost" href="<?= url('auth/login.php') ?>">Sign in</a>
        <a class="btn btn-lime" href="<?= url('auth/register.php') ?>">Create account</a>
        <?php endif ?>
      </div>
    </div>
  </div>
</nav>
<main id="main">
