<?php
require __DIR__ . '/../includes/init.php';
$u = action();
$in = new Input($_POST);
$data = ['name' => $in->text('name', 'your name', 2, 100), 'phone' => $in->optional('phone', 'the phone number', 30), ...$in->place(false), 'bio' => $in->optional('bio', 'the bio', 500)];
if ($u['role'] === 'organization') {
    $data['organization_name'] = $in->text('organization_name', 'the organization name', 2, 150);
}
$in->check();
if ($image = upload_image('avatar', 'profiles')) {
    $data['avatar'] = $image;
}
save('users', $data, (int) $u['id']);
if ($image) {
    delete_upload($u['avatar']);
}
ok('Your profile has been updated.', 'user/profile.php');
