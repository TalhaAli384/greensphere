<?php
require __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abort(405);
}
check_csrf();
$in = new Input($_POST);
$email = $in->email();
$in->check();
throttle('newsletter', 10, 60);
q('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)', [$email]);
ok('You are subscribed.');
