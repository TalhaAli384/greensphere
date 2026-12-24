<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$layout = 'app';
$title = 'Profile';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Your name appears with your comments. Only your first name is shown on reports.'); ?>
<div class="panel" style="max-width:820px"><div class="d-flex gap-3 align-items-center mb-4"><?= avatar($u, 'avatar-lg') ?><div><h2 class="mb-1"><?= e($u['name']) ?></h2><span class="text-secondary"><?= e($u['email']) ?></span></div></div>
<?= form_open('actions/profile-update.php') . ($u['role'] === 'organization' ? field('organization_name', 'Organization name', ['value' => $u['organization_name'], 'attrs' => 'maxlength="150"']) : '') ?>
<div class="row g-3"><div class="col-md-6"><?= field('name', 'Full name', ['value' => $u['name'], 'attrs' => 'autocomplete="name" minlength="2" maxlength="100"']) ?></div><div class="col-md-6"><?= field('phone', 'Phone', ['type' => 'tel', 'required' => false, 'value' => $u['phone'], 'attrs' => 'autocomplete="tel" maxlength="30"']) ?></div></div>
<?= place_fields($u, false) ?>
<?= field('bio', 'About you', ['type' => 'textarea', 'rows' => 3, 'required' => false, 'value' => $u['bio'], 'attrs' => 'maxlength="500"']) . image_field('avatar', 'Profile photo') . submit('Save profile') ?></form></div>
<?php require __DIR__ . '/../includes/footer.php';
