<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
$st = ['New', 'Read', 'Replied'];
[$w, $p] = admin_where(['m.name', 'm.email', 'm.subject', 'm.message'], ['status' => ['m.status', $st]]);
$res = paged('SELECT m.* FROM contact_messages m', 'contact_messages m', $w, $p, "m.status='New' DESC, m.created_at DESC", 10);
$title = 'Contact messages';
$text = 'Reply from your own email, then mark the message as replied.';
$statuses = ['status' => opts($st, 'Any status')];
$heads = ['From', 'Message', 'Date', 'Status'];
$empty = 'No messages match these filters.';
$row = static fn(array $m): array => [two($m['name'], $m['email']), '<b>' . e($m['subject']) . '</b><br>' . nl2br(e($m['message'])), e(day($m['created_at'])), badge($m['status']),
    '<a class="btn btn-soft btn-sm" href="mailto:' . e($m['email']) . '?subject=' . e(rawurlencode('Re: ' . $m['subject'])) . '">Reply</a>' . ($m['status'] === 'New' ? action_button('actions/message-status.php', ['id' => $m['id'], 'status' => 'Read'], 'Mark read') : '') . ($m['status'] !== 'Replied' ? action_button('actions/message-status.php', ['id' => $m['id'], 'status' => 'Replied'], 'Mark replied') : '') . delete_button('message', (int) $m['id'], 'This message will be permanently deleted.')];
require ROOT . '/includes/views/admin-list.php';
require __DIR__ . '/../includes/footer.php';
