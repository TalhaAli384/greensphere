<?php
require __DIR__ . '/includes/init.php';
$title = 'About us';
$s = public_stats();
require __DIR__ . '/includes/header.php';
echo page_hero('People see the damage first', 'GreenSphere gives them a direct way to do something about it.', 'forest-lake.jpg'); ?>
<section class="section"><div class="container split">
  <div data-aos="fade-up"><h2>Why we built this</h2><p>A blocked drain, a dumped sofa or a burning rubbish heap is usually noticed by a neighbour long before it reaches an official list. Often that neighbour has no clear place to send the information, and no way to know whether anyone acted.</p><p>GreenSphere puts reporting, volunteering and recycling in one place, and keeps the outcome visible to everyone.</p><a class="btn btn-primary" href="<?= url('auth/register.php') ?>">Create an account</a></div>
  <img class="big" src="<?= asset('images/seedling.jpg') ?>" alt="Hands holding a young seedling with soil" data-aos="fade-left">
</div></section>
<section class="section section-soft"><div class="container"><h2 class="mb-5" data-aos="fade-up">What we hold ourselves to</h2><div class="tip-list" data-aos="fade-up">
  <div><h3>Verified means checked</h3><p>Points, badges and statistics count only activity that a moderator or organizer has confirmed.</p></div>
  <div><h3>Privacy by default</h3><p>The public sees an approximate area. Addresses and exact coordinates stay with the people handling the report.</p></div>
  <div><h3>Open progress</h3><p>Each report has a tracking ID and a full status history, including the reason for any rejection.</p></div>
</div></div></section>
<section class="section"><div class="container"><h2 class="mb-5" data-aos="fade-up">Who takes part</h2><div class="cats" data-aos="fade-up">
  <?php foreach ([['bi-person', 'Citizens', 'Report problems, join campaigns and log recycling', 'auth/register.php'], ['bi-buildings', 'Organizations', 'Run campaigns and resolve assigned reports', 'auth/register.php?type=organization'], ['bi-people', 'Volunteers', 'Give time and skills to local campaigns', 'volunteer.php'], ['bi-shield-check', 'Moderators', 'Review reports and keep information reliable', 'contact.php']] as [$i, $t, $d, $l]): ?>
  <a href="<?= url($l) ?>"><?= icon($i) ?><span><b><?= $t ?></b><small><?= $d ?></small></span></a><?php endforeach ?>
</div></div></section>
<section class="numbers"><div class="container"><dl><?php foreach ([['verified', 'Verified reports'], ['resolved', 'Issues resolved'], ['volunteers', 'Registered volunteers'], ['centers', 'Verified recycling centers'], ['cities', 'Cities with reports']] as [$k, $t]): ?><div><div><dt><?= $t ?></dt><dd data-count="<?= $s[$k] ?>"><?= $s[$k] ?></dd></div></div><?php endforeach ?></dl></div></section>
<?php require __DIR__ . '/includes/footer.php';
