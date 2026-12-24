<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
[$w, $p] = admin_where(['c.name', 'c.description']);
$res = paged('SELECT c.*, (SELECT COUNT(*) FROM environmental_reports r WHERE r.category_id=c.id) n FROM environmental_categories c', 'environmental_categories c', $w, $p, 'c.name', 20);
$title = 'Report categories';
$text = 'Turn a category off to stop new reports while keeping old ones.';
$button = add_button('category', 'New category');
$heads = ['Category', 'Reports', 'Status'];
$empty = 'No categories match.';
$row = static fn(array $c): array => [icon($c['icon']) . ' ' . two($c['name'], (string) $c['description']), e($c['n']), $c['is_active'] ? badge('Active') : '<span class="tag tag-mute">Off</span>', edit_button('category', $c) . ($c['n'] ? '' : delete_button('category', (int) $c['id'], 'This category will be permanently deleted.'))];
require ROOT . '/includes/views/admin-list.php';
echo modal_open('category', 'Category', 'actions/category-save.php') . field('name', 'Name', ['attrs' => 'minlength="3" maxlength="80"']) . field('icon', 'Icon', ['value' => 'bi-exclamation-triangle', 'attrs' => 'maxlength="50"', 'hint' => 'A Bootstrap Icons name, for example bi-tree.']) . field('description', 'Description', ['required' => false, 'attrs' => 'maxlength="255"']) . field('is_active', 'Accept new reports', ['type' => 'switch', 'value' => 1]) . modal_close();
require __DIR__ . '/../includes/footer.php';
