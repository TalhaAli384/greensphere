<?php
/** Changing the password signs out every other session. */
require __DIR__ . '/../includes/init.php';
$u = action();
throttle('password', 8, 15, 'u' . $u['id']);
$in = new Input($_POST);
$pass = $in->password();
if (!password_verify(is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '', (string) val('SELECT password_hash FROM users WHERE id=?', [$u['id']]))) {
    $in->errors['current_password'] = 'This is not your current password.';
}
$in->check();
q('UPDATE users SET password_hash=?, session_version=session_version+1 WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
session_regenerate_id(true);
$_SESSION['ver'] = (int) $u['session_version'] + 1;
ok('Your password has been changed.');
