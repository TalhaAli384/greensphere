<?php
require __DIR__ . '/../includes/init.php';
$u = require_login();
$res = paged('SELECT * FROM notifications n', 'notifications n', 'n.user_id=?', [$u['id']], 'n.created_at DESC, n.id DESC', 15);
$layout = 'app';
$title = 'Notifications';
require __DIR__ . '/../includes/header.php';
echo app_head($title, '', action_button('actions/notification-read.php', [], 'Mark all as read', 'btn-soft')); ?>
<div id="results"><?php if ($res['rows']): ?><div class="panel p-3"><?php foreach ($res['rows'] as $n): ?><a class="bell-item<?= $n['is_read'] ? '' : ' new' ?>" data-note="<?= $n['id'] ?>" href="<?= e(url($n['link'] ?: 'user/notifications.php')) ?>"><?= icon($n['icon']) ?><span><b><?= e($n['title']) ?></b><?= e($n['message']) ?><br><small><?= e(ago($n['created_at'])) ?></small></span></a><?php endforeach ?></div><?= pagination($res) ?><?php else: echo empty_state('bi-bell', 'No notifications', 'Updates about your reports and campaigns will appear here.'); endif ?></div>
<?php require __DIR__ . '/../includes/footer.php';
