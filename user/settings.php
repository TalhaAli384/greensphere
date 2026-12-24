<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$layout = 'app';
$title = 'Settings';
require __DIR__ . '/../includes/header.php';
echo app_head($title); ?>
<div class="row g-4"><div class="col-lg-6"><div class="panel"><h2>Preferences</h2><?= form_open('actions/settings-update.php', '', 'data-keep') . field('notify_reports', 'Notify me when my reports change status', ['type' => 'switch', 'value' => $u['notify_reports']]) . field('notify_campaigns', 'Notify me about my campaigns', ['type' => 'switch', 'value' => $u['notify_campaigns']]) . field('show_on_leaderboard', 'Show me on the leaderboard', ['type' => 'switch', 'value' => $u['show_on_leaderboard']]) ?><p class="form-text mb-3">Cancellations and points are always notified.</p><?= submit('Save preferences') ?></form></div></div>
<div class="col-lg-6"><div class="panel"><h2>Change password</h2><?= form_open('actions/password-change.php') . field('current_password', 'Current password', ['type' => 'password', 'attrs' => 'autocomplete="current-password"']) . field('password', 'New password', ['type' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"', 'hint' => 'At least 8 characters, with a letter and a number.']) . field('password_confirm', 'Repeat new password', ['type' => 'password', 'attrs' => 'autocomplete="new-password"']) ?><p class="form-text mb-3">Your other devices will be signed out.</p><?= submit('Change password') ?></form></div></div></div>
<?php require __DIR__ . '/../includes/footer.php';
