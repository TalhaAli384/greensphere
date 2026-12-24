<?php
require __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abort(405);
}
check_csrf();
$in = new Input($_POST);
$d = ['name' => $in->text('name', 'your name', 2, 100), 'email' => $in->email(), 'subject' => $in->text('subject', 'a subject', 3, 150), 'message' => $in->text('message', 'a message', 10, 3000)];
$in->check();
throttle('contact', 5, 60);
save('contact_messages', $d);
ok('Thank you. Your message has been sent.');
