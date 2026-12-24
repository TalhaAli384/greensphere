<?php
require __DIR__ . '/../includes/init.php';
$u = action();
$in = new Input($_POST);
save('users', ['notify_reports' => $in->bool('notify_reports'), 'notify_campaigns' => $in->bool('notify_campaigns'), 'show_on_leaderboard' => $in->bool('show_on_leaderboard')], (int) $u['id']);
ok('Your settings have been saved.');
