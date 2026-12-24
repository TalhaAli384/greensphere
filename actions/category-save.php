<?php
require __DIR__ . '/../includes/init.php';
action('admin');
$id = post_id();
$in = new Input($_POST);
$d = ['name' => $in->text('name', 'a name', 3, 80), 'icon' => $in->text('icon', 'an icon', 4, 50), 'description' => $in->optional('description', 'the description', 255), 'is_active' => $in->bool('is_active')];
if (!isset($in->errors['icon']) && !preg_match('/^bi-[a-z0-9-]+$/', $d['icon'])) {
    $in->errors['icon'] = 'Use a Bootstrap Icons name such as bi-tree.';
}
if (val('SELECT 1 FROM environmental_categories WHERE name=? AND id<>?', [$d['name'], $id])) {
    $in->errors['name'] = 'This category already exists.';
}
$in->check();
save('environmental_categories', $d, $id ?: null);
ok('The category has been saved.');
