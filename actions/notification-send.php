<?php
require __DIR__ . '/../includes/init.php';
action('admin');
$in = new Input($_POST);
$to = $in->choice('audience', 'who to notify', ['all', 'user', 'organization', 'moderator', 'volunteers']);
$title = $in->text('title', 'a title', 3, 150);
$msg = $in->text('message', 'a message', 5, 500);
$in->check();
$where = match ($to) { 'all' => '1=1', 'volunteers' => 'id IN (SELECT user_id FROM volunteers)', default => "role='$to'" };
$n = q("INSERT INTO notifications (user_id,icon,title,message) SELECT id,'bi-megaphone',?,? FROM users WHERE status='active' AND $where", [$title, $msg])->rowCount();
ok('Sent to ' . plural($n, 'person', 'people') . '.');
