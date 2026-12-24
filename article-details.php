<?php
require __DIR__ . '/includes/init.php';
$a = one('SELECT a.*, u.name author FROM articles a LEFT JOIN users u ON u.id=a.author_id WHERE a.id=?', [get_int('id')]) ?? abort(404);
if ($a['status'] !== 'Published' && !is_staff()) {
    abort(404);
}
$comments = all("SELECT c.*, u.name, u.avatar FROM comments c JOIN users u ON u.id=c.user_id WHERE c.article_id=? AND (c.status='Approved' OR (c.status='Pending' AND c.user_id=?)) ORDER BY c.created_at DESC LIMIT 100", [$a['id'], uid()]);
$more = all("SELECT * FROM articles WHERE status='Published' AND id<>? ORDER BY category=? DESC, published_at DESC LIMIT 3", [$a['id'], $a['category']]);
$title = $a['title'];
$desc = $a['excerpt'];
require __DIR__ . '/includes/header.php'; ?>
<article class="section pt-5"><div class="container" style="max-width:860px">
  <p><a class="more" href="<?= url('articles.php') ?>"><?= icon('bi-arrow-left') ?> All articles</a></p>
  <?php if ($a['status'] === 'Draft'): ?><div class="note"><?= icon('bi-pencil') ?><span>Draft preview. Only staff can see this page.</span></div><?php endif ?>
  <span class="tag tag-mute"><?= e($a['category']) ?></span>
  <h1 class="mt-3"><?= e($a['title']) ?></h1><p class="text-secondary"><?= e($a['author'] ?? 'GreenSphere') ?><?= $a['published_at'] ? ', ' . e(day($a['published_at'])) : '' ?></p>
  <img class="cover my-3" src="<?= img($a['image'], 'forest-lake.jpg') ?>" alt="">
  <div class="prose"><?= rich_text($a['content']) ?></div>
  <?php if ($a['video_id']): ?><iframe class="video" src="https://www.youtube-nocookie.com/embed/<?= e($a['video_id']) ?>" title="Video for <?= e($a['title']) ?>" loading="lazy" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe><?php endif ?>
  <section class="mt-5" id="comments"><h2 class="h4 mb-4"><?= plural(count($comments), 'comment') ?></h2>
    <?php if (uid()): ?><?= form_open('actions/comment-create.php', 'mb-4') ?><input type="hidden" name="article_id" value="<?= $a['id'] ?>"><?= field('body', 'Add a comment', ['type' => 'textarea', 'rows' => 3, 'attrs' => 'minlength="3" maxlength="1000"', 'hint' => 'Comments appear after a moderator approves them.']) . submit('Post comment') ?></form>
    <?php else: ?><p><a href="<?= e(url('auth/login.php?next=' . rawurlencode('article-details.php?id=' . $a['id']))) ?>">Sign in</a> to comment.</p><?php endif ?>
    <?php foreach ($comments as $c): ?><div class="comment"><?= avatar($c) ?><div><b><?= e($c['name']) ?></b> <small class="text-secondary"><?= e(ago($c['created_at'])) ?></small> <?= $c['status'] === 'Pending' ? '<span class="tag tag-wait">Awaiting approval</span>' : '' ?><p><?= nl2br(e($c['body'])) ?></p></div></div><?php endforeach ?>
  </section>
</div></article>
<section class="section section-soft"><div class="container"><h2 class="mb-4">Keep reading</h2><?= grid($more, 'article_card') ?></div></section>
<?php require __DIR__ . '/includes/footer.php';
