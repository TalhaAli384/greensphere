<?php
require __DIR__ . '/../includes/init.php';
action('admin');
$in = new Input($_POST);
$s = $in->choice('status', 'a status', ['Read', 'Replied']);
$in->check();
$m = one('SELECT id FROM contact_messages WHERE id=?', [post_id()]) ?? abort(404);
save('contact_messages', ['status' => $s], (int) $m['id']);
ok('The message is marked as ' . strtolower($s) . '.');
