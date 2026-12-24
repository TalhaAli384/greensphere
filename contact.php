<?php
require __DIR__ . '/includes/init.php';
$title = 'Contact us';
$mail = setting('contact_email');
$phone = setting('contact_phone');
require __DIR__ . '/includes/header.php';
echo page_hero('Contact us', 'Questions, partnerships or a problem with the site: we would like to hear from you.', 'field.jpg'); ?>
<section class="section"><div class="container"><div class="row g-5">
  <div class="col-lg-4"><h2 class="h4">Other ways to reach us</h2><ul class="facts"><?php if ($mail): ?><li><?= icon('bi-envelope') ?><a href="mailto:<?= e($mail) ?>"><?= e($mail) ?></a></li><?php endif ?><?php if ($phone): ?><li><?= icon('bi-telephone') ?><?= e($phone) ?></li><?php endif ?><li><?= icon('bi-geo-alt') ?><?= e(setting('contact_address')) ?></li></ul><div class="note"><?= icon('bi-exclamation-triangle') ?><span>GreenSphere is not an emergency service. If people are in danger, call your local emergency number. In Pakistan, call Rescue 1122 where it operates, or police on 15.</span></div></div>
  <div class="col-lg-8"><div class="panel"><h2>Send a message</h2><?= form_open('actions/contact-create.php') ?><div class="row g-3"><div class="col-md-6"><?= field('name', 'Name', ['value' => user()['name'] ?? '', 'attrs' => 'autocomplete="name" maxlength="100"']) ?></div><div class="col-md-6"><?= field('email', 'Email', ['type' => 'email', 'value' => user()['email'] ?? '', 'attrs' => 'autocomplete="email" maxlength="190"']) ?></div></div><?= field('subject', 'Subject', ['attrs' => 'maxlength="150"']) . field('message', 'Message', ['type' => 'textarea', 'rows' => 6, 'attrs' => 'minlength="10" maxlength="3000"']) . submit('Send message') ?></form></div></div>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php';
