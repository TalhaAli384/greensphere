<?php
/** Request a reset link, or choose a new password when a valid ?token= is present. */
require __DIR__ . '/../includes/init.php';
$token = is_string($_REQUEST['token'] ?? null) ? $_REQUEST['token'] : '';
$reset = $token !== '' ? one("SELECT p.* FROM password_resets p JOIN users u ON u.id=p.user_id WHERE p.token_hash=? AND p.used_at IS NULL AND p.expires_at>NOW() AND u.status='active'", [hash('sha256', $token)]) : null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $in = new Input($_POST);
    if ($token !== '') {
        if (!$reset) {
            fail('This link has expired or was already used. Request a new one.', [], 410);
        }
        $pass = $in->password();
        $in->check();
        tx(static function () use ($reset, $pass): void {
            q('UPDATE users SET password_hash=?, session_version=session_version+1 WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $reset['user_id']]);
            q('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL', [$reset['user_id']]);
        });
        ok('Your password has been changed. Please sign in.', 'auth/login.php');
    }
    $email = (string) $in->email();
    $in->check();
    throttle('forgot', 5, 30);
    $u = one("SELECT * FROM users WHERE email=? AND status='active'", [$email]);
    if ($u) {
        $new = bin2hex(random_bytes(32));
        save('password_resets', ['user_id' => $u['id'], 'token_hash' => hash('sha256', $new), 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
        send_mail($email, 'Reset your GreenSphere password', "Hello $u[name],\n\nOpen this link within one hour to choose a new password:\n" . absolute_url('auth/forgot-password.php?token=' . $new) . "\n\nIf you did not ask for this, you can ignore this email.");
    }
    // The same answer either way, so the form does not reveal who has an account
    ok('If that address has an account, a reset link is on its way.');
}
$title = 'Reset password';
require __DIR__ . '/../includes/header.php'; ?>
<section class="auth"><div class="auth-art" style="--img:url('<?= asset('images/forest-lake.jpg') ?>')"><h2>Happens to everyone. You will be back in a minute.</h2></div><div class="auth-form"><div>
<?php if ($reset): ?><h1>Choose a new password</h1><?= form_open('auth/forgot-password.php') ?><input type="hidden" name="token" value="<?= e($token) ?>"><?= field('password', 'New password', ['type' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"', 'hint' => 'At least 8 characters, with a letter and a number.']) . field('password_confirm', 'Repeat password', ['type' => 'password', 'attrs' => 'autocomplete="new-password"']) . submit('Change password', 'btn-primary btn-lg w-100') ?></form>
<?php else: ?><h1>Reset password</h1><?php if ($token !== ''): ?><div class="note"><?= icon('bi-clock-history') ?><span>That link has expired or was already used. Request a new one below.</span></div><?php endif ?><p class="text-secondary mb-4">Enter your email and we will send a link that works for one hour.</p><?= form_open('auth/forgot-password.php') . field('email', 'Email', ['type' => 'email', 'attrs' => 'autocomplete="email"']) . submit('Send reset link', 'btn-primary btn-lg w-100') ?></form><p class="mt-4"><a href="<?= url('auth/login.php') ?>">Back to sign in</a></p><?php endif ?>
</div></div></section>
<?php require __DIR__ . '/../includes/footer.php';
