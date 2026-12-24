<?php
require __DIR__ . '/../includes/init.php';
require_login(...STAFF);
$st = ['Pending', 'Approved', 'Rejected'];
[$w, $p] = admin_where(['c.body', 'u.name', 'a.title'], ['status' => ['c.status', $st]]);
$from = 'comments c JOIN users u ON u.id=c.user_id JOIN articles a ON a.id=c.article_id';
$res = paged("SELECT c.*, u.name person, a.title article FROM $from", $from, $w, $p, "c.status='Pending' DESC, c.created_at DESC", 10);
$title = 'Comments';
$text = 'Comments are public only after approval.';
$statuses = ['status' => opts($st, 'Any status')];
$heads = ['Comment', 'Author', 'Date', 'Status'];
$empty = 'No comments match these filters.';
$row = static fn(array $c): array => [e($c['body']) . '<small>On <a href="' . url('article-details.php?id=' . $c['article_id']) . '">' . e($c['article']) . '</a></small>', e($c['person']), e(day($c['created_at'])), badge($c['status']),
    ($c['status'] !== 'Approved' ? action_button('actions/comment-moderate.php', ['id' => $c['id'], 'status' => 'Approved'], 'Approve', 'btn-primary btn-sm') : '') . ($c['status'] !== 'Rejected' ? action_button('actions/comment-moderate.php', ['id' => $c['id'], 'status' => 'Rejected'], 'Reject') : '') . delete_button('comment', (int) $c['id'], 'This comment will be permanently deleted.')];
require ROOT . '/includes/views/admin-list.php';
require __DIR__ . '/../includes/footer.php';
