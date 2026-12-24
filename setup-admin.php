<?php
/**
 * One-time creation of the first administrator.
 * Works only while no administrator exists, and only from this computer.
 * On a remote server use: php database/create-admin.php
 */
require __DIR__ . '/includes/init.php';
if (isset($_SERVER['HTTP_CF_CONNECTING_IP']) || isset($_SERVER['HTTP_X_FORWARDED_FOR']) || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || val("SELECT 1 FROM users WHERE role='admin' LIMIT 1")) {
    abort(404);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $in = new Input($_POST);
    $data = ['name' => $in->text('name', 'your name', 2, 100), 'email' => $in->email(), 'role' => 'admin'];
    $pass = $in->password();
    $in->check();
    if (val('SELECT 1 FROM users WHERE email=?', [$data['email']])) {
        fail('Please check the highlighted fields.', ['email' => 'This email is already used by another account.']);
    }
    $id = save('users', $data + ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
    save('user_points', ['user_id' => $id]);
    login_user(one('SELECT * FROM users WHERE id=?', [$id]));
    ok('The administrator account is ready.', 'admin/dashboard.php');
}
$title = 'Set up administrator';
require __DIR__ . '/includes/header.php'; ?>
<section class="auth-form"><div><h1>Create the administrator</h1><p class="text-secondary mb-4">This page stops working as soon as an administrator exists.</p><?= form_open('setup-admin.php') . field('name', 'Full name') . field('email', 'Email', ['type' => 'email']) . field('password', 'Password', ['type' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"', 'hint' => 'At least 8 characters, with a letter and a number.']) . field('password_confirm', 'Repeat password', ['type' => 'password', 'attrs' => 'autocomplete="new-password"']) . submit('Create administrator', 'btn-primary btn-lg w-100') ?></form></div></section>
<?php require __DIR__ . '/includes/footer.php';
