<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
$sent = all("SELECT title, message, MAX(created_at) d, COUNT(*) n, SUM(is_read) r FROM notifications WHERE icon='bi-megaphone' AND link IS NULL GROUP BY title, message ORDER BY d DESC LIMIT 10");
$layout = 'app';
$title = 'Send notification';
require __DIR__ . '/../includes/header.php';
echo app_head($title, 'Appears in the notification menu of every person you choose.'); ?>
<div class="row g-4"><div class="col-lg-6"><div class="panel"><?= form_open('actions/notification-send.php', '', 'data-confirm="This is sent straight away and cannot be recalled."') . field('audience', 'Send to', ['type' => 'select', 'options' => ['all' => 'Everyone', 'user' => 'Individuals', 'organization' => 'Organizations', 'moderator' => 'Moderators', 'volunteers' => 'Registered volunteers']]) . field('title', 'Title', ['attrs' => 'minlength="3" maxlength="150"']) . field('message', 'Message', ['type' => 'textarea', 'attrs' => 'minlength="5" maxlength="500"']) . submit('Send notification') ?></form></div></div>
<div class="col-lg-6"><div class="panel" id="results"><h2>Recently sent</h2><?php if ($sent): ?><ul class="feed"><?php foreach ($sent as $s): ?><li><?= icon('bi-send') ?><div><b><?= e($s['title']) ?></b><small><?= e($s['message']) ?></small><small><?= e(ago($s['d'])) ?>, read by <?= (int) $s['r'] ?> of <?= (int) $s['n'] ?></small></div></li><?php endforeach ?></ul><?php else: ?><p class="mb-0 text-secondary">Nothing sent yet.</p><?php endif ?></div></div></div>
<?php require __DIR__ . '/../includes/footer.php';
