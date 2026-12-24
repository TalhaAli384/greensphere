<?php
require __DIR__ . '/includes/init.php';
$s = public_stats();
$cats = all("SELECT c.*, (SELECT COUNT(*) FROM environmental_reports r WHERE r.category_id=c.id AND r.status<>'Rejected') n FROM environmental_categories c WHERE c.is_active=1 ORDER BY c.id");
$reports = all(REPORT_SELECT . " WHERE r.status<>'Rejected' ORDER BY (r.is_verified=1 AND EXISTS (SELECT 1 FROM report_images i WHERE i.report_id=r.id)) DESC, r.country='Pakistan' DESC, r.created_at DESC LIMIT 6");
$campaigns = all(CAMPAIGN_SELECT . " WHERE c.status='Active' AND c.end_date>=CURDATE() ORDER BY c.country='Pakistan' DESC, c.start_date LIMIT 3");
$centers = all(CENTER_SELECT . " WHERE c.status='Verified' ORDER BY c.country='Pakistan' DESC, c.id LIMIT 3");
$articles = all("SELECT * FROM articles WHERE status='Published' ORDER BY is_featured DESC, published_at DESC LIMIT 3");
$fixed = all(REPORT_SELECT . " WHERE r.status='Resolved' ORDER BY r.country='Pakistan' DESC, r.resolved_at DESC LIMIT 3");
$areas = array_column(all("SELECT province, COUNT(*) n FROM environmental_reports WHERE country='Pakistan' AND status<>'Rejected' GROUP BY province"), 'n', 'province');
$over = true;
$libs = ['swiper'];
require __DIR__ . '/includes/header.php'; ?>
<section class="hero">
  <img class="hero-img" src="<?= asset('images/hero.jpg') ?>" alt="" fetchpriority="high">
  <div class="leaves" aria-hidden="true"></div>
  <div class="container">
    <h1><span><b>See it.</b></span><span><b>Report it.</b></span><span><b>Restore it.</b></span></h1>
    <div class="hero-row">
      <div>
        <p>GreenSphere connects people who notice environmental damage with the teams who can repair it, across Pakistan and beyond.</p>
        <div class="hero-cta"><a class="btn btn-lime btn-lg" href="<?= url('user/submit-report.php') ?>">Report an Issue</a><a class="btn btn-ghost btn-lg" href="<?= url('volunteer.php') ?>">Join the Movement</a></div>
      </div>
      <?php if ($fixed): ?>
      <aside class="glass" aria-label="Recently resolved reports"><h2>Recently resolved</h2>
        <?php foreach ($fixed as $r): ?><a href="<?= e(url('report-details.php?id=' . $r['tracking_id'])) ?>"><?= icon('bi-check-circle-fill') ?><span><b><?= e($r['title']) ?></b><small><?= e(place($r)) ?></small></span></a><?php endforeach ?>
      </aside>
      <?php endif ?>
    </div>
  </div>
</section>

<section class="numbers" aria-label="Platform statistics"><div class="container"><dl>
  <?php foreach ([['verified', 'Verified reports'], ['resolved', 'Issues resolved'], ['volunteers', 'Registered volunteers'], ['campaigns', 'Campaigns'], ['cities', 'Cities with reports']] as [$k, $t]): ?>
  <div><div><dt><?= $t ?></dt><dd data-count="<?= $s[$k] ?>"><?= number_format($s[$k]) ?></dd></div></div>
  <?php endforeach ?>
</dl></div></section>

<section class="section"><div class="container">
  <div class="section-head" data-aos="fade-up"><div><h2>What have you noticed?</h2><p>Pick a problem to see where it is happening, or report a new one.</p></div></div>
  <div class="cats" data-aos="fade-up">
    <?php foreach ($cats as $c): ?><a href="<?= url('reports.php?category=' . $c['id']) ?>"><?= icon($c['icon']) ?><span><b><?= e($c['name']) ?></b><small><?= e($c['description']) ?></small><small><?= plural((int) $c['n'], 'report') ?></small></span></a><?php endforeach ?>
    <a class="cats-all" href="<?= url('map.php') ?>"><?= icon('bi-map') ?><span><b>See the map</b><small>Reports, campaigns and recycling centers in one view</small></span></a>
  </div>
</div></section>

<section class="section section-dark"><div class="container">
  <div class="section-head" data-aos="fade-up"><div><h2>Working across Pakistan</h2><p>From the coast to the northern valleys. Choose your province or region to see its reports.</p></div><a class="more" href="<?= url('map.php?area=Pakistan') ?>">Open the Pakistan map <?= icon('bi-arrow-right') ?></a></div>
  <ul class="areas" data-aos="fade-up"><?php foreach (PROVINCES as $p): ?><li><a href="<?= e(url('reports.php?area=' . rawurlencode($p))) ?>"><b><?= $p ?></b><span><?= plural((int) ($areas[$p] ?? 0), 'report') ?></span></a></li><?php endforeach ?></ul>
</div></section>

<section class="section section-soft"><div class="container">
  <div class="section-head" data-aos="fade-up"><div><h2>Recent community reports</h2><p>New reports are marked unverified until our team has reviewed them.</p></div><a class="more" href="<?= url('reports.php') ?>">All reports <?= icon('bi-arrow-right') ?></a></div>
  <div class="swiper" data-aos="fade-up"><div class="swiper-wrapper"><?php foreach ($reports as $r): ?><div class="swiper-slide"><?= report_card($r) ?></div><?php endforeach ?></div><div class="swiper-pagination"></div></div>
</div></section>

<section class="section"><div class="container">
  <div class="section-head" data-aos="fade-up"><div><h2>Campaigns looking for people</h2><p>Plant, clean up, or teach. Organizers provide the tools.</p></div><a class="more" href="<?= url('campaigns.php') ?>">All campaigns <?= icon('bi-arrow-right') ?></a></div>
  <?= grid($campaigns, static fn($c) => '<div class="h-100" data-aos="fade-up">' . campaign_card($c) . '</div>') ?>
</div></section>

<section class="section section-soft"><div class="container split">
  <img class="big" src="<?= asset('images/beach-cleanup.jpg') ?>" alt="Two volunteers filling a sack with litter on a beach" loading="lazy" data-aos="fade-right">
  <div data-aos="fade-up"><h2>From a photo to a fixed problem</h2>
    <ol class="steps"><li><b>You report</b><span>Add a photo, a short description and a place on the map.</span></li><li><b>We review</b><span>A moderator checks the details and verifies the report.</span></li><li><b>A team acts</b><span>The report is assigned to an organization that can help.</span></li><li><b>You see the result</b><span>Every status change is recorded, and you are notified.</span></li></ol>
  </div>
</div></section>

<section class="section"><div class="container">
  <div class="section-head" data-aos="fade-up"><div><h2>Recycle it properly</h2><p>Verified centers with opening hours and accepted materials.</p></div><a class="more" href="<?= url('recycling-centers.php') ?>">Find a center <?= icon('bi-arrow-right') ?></a></div>
  <?= grid($centers, 'center_card') ?>
</div></section>

<section class="section section-soft"><div class="container split">
  <div data-aos="fade-up"><h2>Wildlife needs a home too</h2><p>Birds need trees to nest in, clean water to drink and quiet places to rest. When you report illegal tree cutting or help to plant a sapling, you are looking after their home as well as yours.</p><div class="hero-cta mt-4"><a class="btn btn-primary" href="<?= url('campaigns.php?type=Tree+Plantation') ?>">Plant a tree</a><a class="btn btn-soft" href="<?= url('reports.php?category=5') ?>">See deforestation reports</a></div></div>
  <img class="big parrot" src="<?= asset('images/parrot.jpg') ?>" alt="Green parrot perched on a mossy branch" loading="lazy" data-aos="fade-left">
</div></section>

<section class="band section"><img src="<?= asset('images/hills.jpg') ?>" alt="" loading="lazy"><div class="container"><div data-aos="fade-up"><h2>Give a few hours. Leave a place better.</h2><p>Register as a volunteer and tell us what you enjoy and when you are free. Then join any campaign with one click.</p><a class="btn btn-lime btn-lg mt-2" href="<?= url('volunteer.php') ?>">Become a volunteer</a></div></div></section>

<section class="section"><div class="container">
  <div class="section-head" data-aos="fade-up"><div><h2>Learn before you act</h2><p>Short, practical guides you can use today.</p></div><a class="more" href="<?= url('articles.php') ?>">All articles <?= icon('bi-arrow-right') ?></a></div>
  <?= grid($articles, 'article_card') ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php';
