<?php
require __DIR__ . '/../includes/init.php';
action(...STAFF);
$in = new Input($_POST);
$s = $in->choice('status', 'a decision', ['Approved', 'Rejected']);
$in->check();
$c = one('SELECT id FROM comments WHERE id=?', [post_id()]) ?? abort(404);
save('comments', ['status' => $s], (int) $c['id']);
ok('The comment is ' . strtolower($s) . '.');
