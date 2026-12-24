<?php
require __DIR__ . '/../includes/init.php';
require_login(...STAFF);
[$w, $p] = admin_where(['a.title', 'a.excerpt'], ['status' => ['a.status', ['Draft', 'Published']], 'category' => ['a.category', ARTICLE_CATEGORIES]]);
$res = paged('SELECT a.*, u.name author FROM articles a LEFT JOIN users u ON u.id=a.author_id', 'articles a', $w, $p, 'a.updated_at DESC, a.id DESC', 10);
$title = 'Articles';
$text = 'Write, publish and feature articles.';
$button = add_button('article', 'New article');
$statuses = ['status' => opts(['Draft', 'Published'], 'Any status'), 'category' => opts(ARTICLE_CATEGORIES, 'All topics')];
$heads = ['Article', 'Topic', 'Author', 'Published', 'Status'];
$empty = 'No articles match these filters.';
$row = static fn(array $a): array => ['<a href="' . url('article-details.php?id=' . $a['id']) . '">' . e($a['title']) . '</a>' . ($a['is_featured'] ? '<small>Featured</small>' : ''), e($a['category']), e($a['author'] ?? '—'), e(day($a['published_at'])), badge($a['status']),
    edit_button('article', array_intersect_key($a, array_flip(['id', 'title', 'category', 'excerpt', 'content', 'video_id', 'status', 'is_featured']))) . delete_button('article', (int) $a['id'], 'This article and its comments will be permanently deleted.')];
require ROOT . '/includes/views/admin-list.php';
echo modal_open('article', 'Article', 'actions/article-save.php', 'modal-xl') . field('title', 'Title', ['attrs' => 'minlength="5" maxlength="180"']) . '<div class="row g-3"><div class="col-md-6">' . field('category', 'Topic', ['type' => 'select', 'options' => opts(ARTICLE_CATEGORIES, 'Choose one')]) . '</div><div class="col-md-6">' . field('status', 'Status', ['type' => 'select', 'options' => opts(['Draft', 'Published'])]) . '</div></div>'
    . field('excerpt', 'Summary', ['type' => 'textarea', 'rows' => 2, 'attrs' => 'minlength="20" maxlength="300"']) . field('content', 'Article text', ['type' => 'textarea', 'rows' => 12, 'attrs' => 'minlength="100"', 'hint' => 'Start a line with "## " for a heading or "- " for a list item.'])
    . field('video_id', 'YouTube video', ['required' => false, 'placeholder' => 'https://www.youtube.com/watch?v=…', 'attrs' => 'maxlength="200"']) . image_field('image', 'Cover photo') . field('is_featured', 'Feature this article', ['type' => 'switch']) . modal_close('Save article');
require __DIR__ . '/../includes/footer.php';
