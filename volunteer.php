<?php
require __DIR__ . '/includes/init.php';
$title = 'Volunteer registration';
$v = uid() ? one('SELECT * FROM volunteers WHERE user_id=?', [uid()]) : null;
require __DIR__ . '/includes/header.php';
echo page_hero('Volunteer with us', 'No experience needed. Tell us what you like doing and when you are free.', 'volunteer.jpg'); ?>
<section class="section"><div class="container"><div class="row g-5">
  <div class="col-lg-5"><h2>What to expect</h2><ol class="steps"><li><b>Register once</b><span>Your details are visible only to our team.</span></li><li><b>Choose a campaign</b><span>Reserve a place while there is room.</span></li><li><b>Take part</b><span>The organizer records who attended.</span></li><li><b>Earn green points</b><span><?= POINTS['cleanup_completed'] ?> points for each campaign you complete.</span></li></ol></div>
  <div class="col-lg-7"><div class="panel">
    <?php if (!uid()): ?><h2>Start with an account</h2><p>Volunteers need an account so organizers can confirm attendance.</p><a class="btn btn-primary" href="<?= url('auth/register.php?next=volunteer.php') ?>">Create account</a> <a class="btn btn-soft" href="<?= url('auth/login.php?next=volunteer.php') ?>">Sign in</a>
    <?php else: ?><h2><?= $v ? 'Your volunteer registration' : 'Register as a volunteer' ?></h2><?= form_open('actions/volunteer-save.php', '', 'data-keep') ?>
      <?= field('phone', 'Phone', ['type' => 'tel', 'value' => $v['phone'] ?? user()['phone'], 'attrs' => 'autocomplete="tel" maxlength="30"', 'hint' => 'Used only for urgent changes to a campaign you joined.']) ?>
      <div class="row g-3"><div class="col-md-6"><?= field('interest', 'Main interest', ['type' => 'select', 'options' => opts(VOLUNTEER_INTERESTS, 'Choose one'), 'value' => $v['interest'] ?? '']) ?></div><div class="col-md-6"><?= field('availability', 'Availability', ['type' => 'select', 'options' => opts(AVAILABILITY, 'Choose one'), 'value' => $v['availability'] ?? '']) ?></div></div>
      <?= field('skills', 'Skills', ['type' => 'textarea', 'rows' => 3, 'required' => false, 'value' => $v['skills'] ?? '', 'attrs' => 'maxlength="500"', 'hint' => 'For example languages, first aid or driving.']) . submit($v ? 'Save changes' : 'Register') ?></form><?php endif ?>
  </div></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php';
