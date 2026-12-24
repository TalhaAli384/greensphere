<?php
/** GET: the signed-in user's latest notifications and unread count. */
require __DIR__ . '/../includes/init.php';
$id = (int) require_login()['id'];
$items = array_map(static fn($n) => ['id' => (int) $n['id'], 'icon' => $n['icon'], 'title' => $n['title'], 'message' => excerpt($n['message'], 90), 'link' => $n['link'], 'is_read' => (bool) $n['is_read'], 'ago' => ago($n['created_at'])],
    all('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC, id DESC LIMIT 6', [$id]));
json_out(['unread' => (int) val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$id]), 'items' => $items]);
