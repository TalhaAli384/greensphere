<?php
require __DIR__ . '/../includes/init.php';
action('admin');
$id = post_id();
$in = new Input($_POST);
$d = ['name' => $in->text('name', 'a name', 3, 60), 'icon' => $in->text('icon', 'an icon', 4, 50), 'description' => $in->optional('description', 'the description', 255)];
if (!isset($in->errors['icon']) && !preg_match('/^bi-[a-z0-9-]+$/', $d['icon'])) {
    $in->errors['icon'] = 'Use a Bootstrap Icons name such as bi-recycle.';
}
if (val('SELECT 1 FROM recycling_materials WHERE name=? AND id<>?', [$d['name'], $id])) {
    $in->errors['name'] = 'This material already exists.';
}
$in->check();
save('recycling_materials', $d, $id ?: null);
ok('The material has been saved.');
