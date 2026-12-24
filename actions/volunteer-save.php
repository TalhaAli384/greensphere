<?php
require __DIR__ . '/../includes/init.php';
$u = action();
$in = new Input($_POST);
$d = [$in->text('phone', 'your phone number', 6, 30), $in->choice('interest', 'an interest', VOLUNTEER_INTERESTS), $in->choice('availability', 'your availability', AVAILABILITY), $in->optional('skills', 'the skills', 500)];
$in->check();
$new = !val('SELECT 1 FROM volunteers WHERE user_id=?', [$u['id']]);
q('INSERT INTO volunteers (user_id,phone,interest,availability,skills) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE phone=VALUES(phone),interest=VALUES(interest),availability=VALUES(availability),skills=VALUES(skills)', [$u['id'], ...$d]);
ok($new ? 'You are registered. Choose a campaign to get started.' : 'Your details have been updated.', $new ? 'campaigns.php' : null);
