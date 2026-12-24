<?php
require __DIR__ . '/../includes/init.php';
action('admin');
$in = new Input($_POST);
$d = ['contact_email' => (string) $in->email('contact_email'), 'contact_phone' => $in->text('contact_phone', 'the phone number', 0, 30), 'contact_address' => $in->text('contact_address', 'the address', 0, 255), 'registration_open' => (string) $in->bool('registration_open'), 'demo_notice' => (string) $in->bool('demo_notice')];
$in->check();
foreach ($d as $k => $v) {
    q('INSERT INTO settings (name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)', [$k, $v]);
}
ok('The settings have been saved.');
