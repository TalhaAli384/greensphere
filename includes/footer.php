</main>
<?php if ($layout === 'app'): ?></div><?php else: ?>
<footer class="site-foot">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-4"><a class="brand" href="<?= url('index.php') ?>"><img src="<?= asset('icons/logo.svg') ?>" alt="" width="34" height="34">GreenSphere</a><p>Protect Nature. Empower Communities. Build a Sustainable Future.</p></div>
      <div class="col-6 col-lg-2"><h2>Take action</h2><a href="<?= url('user/submit-report.php') ?>">Report an issue</a><a href="<?= url('campaigns.php') ?>">Join a campaign</a><a href="<?= url('volunteer.php') ?>">Volunteer</a><a href="<?= url('recycling-centers.php') ?>">Recycle</a></div>
      <div class="col-6 col-lg-2"><h2>Explore</h2><a href="<?= url('reports.php') ?>">Reports</a><a href="<?= url('map.php') ?>">Map</a><a href="<?= url('articles.php') ?>">Learn</a><a href="<?= url('about.php') ?>">About us</a><a href="<?= url('contact.php') ?>">Contact</a></div>
      <div class="col-lg-4"><h2>Newsletter</h2><p>Campaigns and practical advice, by email.</p><?= form_open('actions/newsletter-subscribe.php', 'news') ?><input class="form-control" type="email" name="email" placeholder="Email address" aria-label="Email address" required><?= submit('Subscribe', 'btn-lime') ?><div class="invalid-feedback" data-for="email"></div></form></div>
    </div>
    <div class="foot-end"><span>© <?= date('Y') ?> GreenSphere</span><?php if (setting('demo_notice') === '1'): ?><span>Showing demonstration data. People, places and incidents are fictional.</span><?php endif ?><span><a href="<?= url('privacy.php') ?>">Privacy</a><a href="<?= url('terms.php') ?>">Terms</a></span></div>
  </div>
</footer>
<?php endif ?>
<script src="<?= asset('vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('vendor/swal/sweetalert2.all.min.js') ?>"></script>
<?php if ($layout === 'public'): ?><script src="<?= asset('vendor/aos/aos.js') ?>"></script>
<script src="<?= asset('vendor/gsap/gsap.min.js') ?>"></script>
<script src="<?= asset('vendor/gsap/ScrollTrigger.min.js') ?>"></script><?php endif ?>
<?php if (in_array('swiper', $libs, true)): ?><script src="<?= asset('vendor/swiper/swiper-bundle.min.js') ?>"></script><?php endif ?>
<?php if (in_array('map', $libs, true)): ?><script src="<?= asset('vendor/leaflet/leaflet.js') ?>"></script><script src="<?= asset('js/map.js') ?>"></script><?php endif ?>
<?php if (in_array('charts', $libs, true)): ?><script src="<?= asset('vendor/chart/chart.umd.js') ?>"></script><script src="<?= asset('js/charts.js') ?>"></script><?php endif ?>
<script src="<?= asset('js/app.js') ?>"></script>
<?php if ($layout === 'public'): ?><script src="<?= asset('js/motion.js') ?>"></script><?php endif ?>
</body>
</html>
