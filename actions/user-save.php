<?php
/** Administrators create accounts and change roles or status. */
require __DIR__ . '/../includes/init.php';
$u = action('admin');
$id = post_id();
$old = $id ? (one('SELECT * FROM users WHERE id=?', [$id]) ?? abort(404)) : null;
$in = new Input($_POST);
$role = $in->choice('role', 'a role', ['admin', 'moderator', 'user', 'organization']);
$d = ['name' => $in->text('name', 'the name', 2, 100), 'email' => $in->email(), 'role' => $role, 'status' => $in->choice('status', 'a status', ['active', 'pending', 'suspended']), 'organization_name' => $role === 'organization' ? $in->text('organization_name', 'the organization name', 2, 150) : null];
$pass = $old ? null : $in->password();
if ($id === uid() && ($role !== 'admin' || $d['status'] !== 'active')) {
    $in->errors['role'] = 'You cannot remove your own administrator access.';
}
if (!isset($in->errors['email']) && val('SELECT 1 FROM users WHERE email=? AND id<>?', [$d['email'], $id])) {
    $in->errors['email'] = 'Another account uses this email.';
}
$in->check();
if ($pass !== null) {
    $d['password_hash'] = password_hash($pass, PASSWORD_DEFAULT);
}
$uid = save('users', $d, $id ?: null);
if (!$old) {
    save('user_points', ['user_id' => $uid]);
} elseif ($old['status'] === 'pending' && $d['status'] === 'active') {
    notify($uid, 'bi-check2-circle', 'Your account is approved', 'Welcome to GreenSphere. You can now create campaigns.', 'user/dashboard.php');
    send_mail($d['email'], 'Your GreenSphere account is approved', "Hello $d[name],\n\nYou can now sign in: " . absolute_url('auth/login.php'));
}
ok($old ? 'The account has been updated.' : 'The account has been created.');
