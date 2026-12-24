<?php
require __DIR__ . '/../includes/init.php';
if (user()) {
    redirect(home_for(user()));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $in = new Input($_POST);
    $email = (string) $in->email();
    $pass = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($pass === '') {
        $in->errors['password'] = 'Enter your password.';
    }
    $in->check();
    // Limits per account and per address, counting failures only
    rate_check('login', 5, 15, $email);
    rate_check('login-ip', 30, 15);
    $u = one('SELECT * FROM users WHERE email=?', [$email]);
    // A dummy hash keeps the response time the same for unknown addresses
    $good = password_verify($pass, $u['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
    if (!$u || !$good) {
        rate_hit('login', $email);
        rate_hit('login-ip');
        fail('The email or password is incorrect.', ['password' => 'Check your email and password.'], 401);
    }
    if ($u['status'] !== 'active') {
        fail($u['status'] === 'pending' ? 'Your organization account is waiting for approval. We will review it soon.' : 'This account is suspended. Contact us if you think this is a mistake.', [], 403);
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    }
    login_user($u);
    ok('Welcome back, ' . explode(' ', $u['name'])[0] . '.', safe_next(is_string($_POST['next'] ?? null) ? $_POST['next'] : '', home_for($u)));
}
$title = 'Sign in';
require __DIR__ . '/../includes/header.php'; ?>
<section class="auth"><div class="auth-art" style="--img:url('<?= asset('images/hero.jpg') ?>')"><h2>Your neighbourhood is counting on someone noticing.</h2></div><div class="auth-form"><div>
  <h1>Sign in</h1><p class="text-secondary mb-4">New here? <a href="<?= e(url('auth/register.php' . (get_str('next') ? '?next=' . rawurlencode(get_str('next')) : ''))) ?>">Create an account</a></p>
  <?= form_open('auth/login.php') ?><input type="hidden" name="next" value="<?= e(get_str('next')) ?>">
  <?= field('email', 'Email', ['type' => 'email', 'attrs' => 'autocomplete="email"']) . field('password', 'Password', ['type' => 'password', 'attrs' => 'autocomplete="current-password"']) ?>
  <p class="text-end"><a href="<?= url('auth/forgot-password.php') ?>">Forgot your password?</a></p><?= submit('Sign in', 'btn-primary btn-lg w-100') ?></form>
</div></div></section>
<?php require __DIR__ . '/../includes/footer.php';
