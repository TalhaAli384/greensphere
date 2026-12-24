<?php
require __DIR__ . '/../includes/init.php';
$u = action();
$in = new Input($_POST);
$body = $in->text('body', 'your comment', 3, 1000);
$in->check();
$a = one("SELECT id FROM articles WHERE id=? AND status='Published'", [post_id('article_id')]) ?? abort(404);
throttle('comment', 8, 15, 'u' . $u['id']);
save('comments', ['article_id' => $a['id'], 'user_id' => $u['id'], 'body' => $body]);
ok('Thank you. Your comment will appear once it is approved.', 'article-details.php?id=' . $a['id'] . '#comments');
