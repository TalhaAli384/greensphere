<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
[$w, $p] = admin_where(['s.email']);
$res = paged('SELECT s.* FROM newsletter_subscribers s', 'newsletter_subscribers s', $w, $p, 's.created_at DESC, s.id DESC', 20);
$title = 'Newsletter subscribers';
$text = 'Download the list to use it in your newsletter tool.';
$button = '<a class="btn btn-soft" href="' . url('api/export.php?type=subscribers') . '">' . icon('bi-download') . ' Download CSV</a>';
$heads = ['Email', 'Subscribed'];
$empty = 'Sign-ups from the website footer will appear here.';
$row = static fn(array $s): array => [e($s['email']), e(day($s['created_at'])), delete_button('subscriber', (int) $s['id'], 'This address will be removed from the newsletter list.')];
require ROOT . '/includes/views/admin-list.php';
require __DIR__ . '/../includes/footer.php';
