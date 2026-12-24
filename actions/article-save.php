<?php
require __DIR__ . '/../includes/init.php';
$u = action(...STAFF);
$id = post_id();
$old = $id ? (one('SELECT * FROM articles WHERE id=?', [$id]) ?? abort(404)) : null;
$in = new Input($_POST);
$data = ['title' => $in->text('title', 'a title', 5, 180), 'category' => $in->choice('category', 'a topic', ARTICLE_CATEGORIES), 'excerpt' => $in->text('excerpt', 'a summary', 20, 300), 'content' => $in->text('content', 'the article text', 100, 50000), 'status' => $in->choice('status', 'a status', ['Draft', 'Published']), 'is_featured' => $in->bool('is_featured')];
$video = $in->optional('video_id', 'the video link', 200);
if ($video && !preg_match('~(?:^|v=|youtu\.be/|embed/|shorts/)([A-Za-z0-9_-]{11})(?:$|[?&#])~', $video, $m)) {
    $in->errors['video_id'] = 'Paste a YouTube link.';
}
$data['video_id'] = $m[1] ?? null;
$in->check();
if ($image = upload_image('image', 'articles')) {
    $data['image'] = $image;
}
if ($data['status'] === 'Published' && empty($old['published_at'])) {
    $data['published_at'] = date('Y-m-d H:i:s');
}
save('articles', $data + ($old ? [] : ['author_id' => $u['id']]), $id ?: null);
if ($image && $old) {
    delete_upload($old['image']);
}
ok($data['status'] === 'Published' ? 'The article is published.' : 'The draft has been saved.');
