<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
[$w, $p] = admin_where(['m.name', 'm.description']);
$res = paged('SELECT m.*, (SELECT COUNT(*) FROM recycling_center_materials x WHERE x.material_id=m.id) n FROM recycling_materials m', 'recycling_materials m', $w, $p, 'm.name', 20);
$title = 'Recycling materials';
$text = 'Materials that centers can accept.';
$button = add_button('material', 'New material');
$heads = ['Material', 'Centers'];
$empty = 'No materials match.';
$row = static fn(array $m): array => [icon($m['icon']) . ' ' . two($m['name'], (string) $m['description']), e($m['n']), edit_button('material', $m) . ($m['n'] ? '' : delete_button('material', (int) $m['id'], 'This material will be permanently deleted.'))];
require ROOT . '/includes/views/admin-list.php';
echo modal_open('material', 'Material', 'actions/material-save.php') . field('name', 'Name', ['attrs' => 'minlength="3" maxlength="60"']) . field('icon', 'Icon', ['value' => 'bi-recycle', 'attrs' => 'maxlength="50"', 'hint' => 'A Bootstrap Icons name, for example bi-cup.']) . field('description', 'Preparation advice', ['required' => false, 'attrs' => 'maxlength="255"']) . modal_close();
require __DIR__ . '/../includes/footer.php';
