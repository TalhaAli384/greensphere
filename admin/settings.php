<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
$layout = 'app';
$title = 'System settings';
require __DIR__ . '/../includes/header.php';
echo app_head($title); ?>
<div class="panel" style="max-width:720px"><?= form_open('actions/site-settings.php', '', 'data-keep') . field('contact_email', 'Public contact email', ['type' => 'email', 'value' => setting('contact_email')]) . field('contact_phone', 'Public phone', ['required' => false, 'value' => setting('contact_phone'), 'attrs' => 'maxlength="30"']) . field('contact_address', 'Public address', ['required' => false, 'value' => setting('contact_address'), 'attrs' => 'maxlength="255"']) . field('registration_open', 'Allow new registrations', ['type' => 'switch', 'value' => setting('registration_open') === '1']) . field('demo_notice', 'Show the demonstration data notice in the footer', ['type' => 'switch', 'value' => setting('demo_notice') === '1']) . submit('Save settings') ?></form></div>
<?php require __DIR__ . '/../includes/footer.php';
