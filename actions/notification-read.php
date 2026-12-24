<?php
/** Mark one notification (id) or all of them as read. */
require __DIR__ . '/../includes/init.php';
$u = action();
$id = post_id();
q('UPDATE notifications SET is_read=1 WHERE user_id=?' . ($id ? ' AND id=?' : ''), $id ? [$u['id'], $id] : [$u['id']]);
ok($id ? 'Marked as read.' : 'All notifications are marked as read.');
