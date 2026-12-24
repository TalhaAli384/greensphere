<?php
require __DIR__ . '/../includes/init.php';
if (user()) {
    redirect(home_for(user()));
}
$open = setting('registration_open', '1') === '1';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!$open) {
        fail('Registration is closed at the moment.', [], 403);
    }
    $in = new Input($_POST);
    $role = $in->choice('role', 'an account type', ['user', 'organization']);
    $data = ['name' => $in->text('name', 'your name', 2, 100), 'email' => $in->email(), 'role' => $role, ...$in->place(),
        'organization_name' => $role === 'organization' ? $in->text('organization_name', 'the organization name', 2, 150) : null, 'status' => $role === 'organization' ? 'pending' : 'active'];
    $pass = $in->password();
    if (!$in->bool('terms')) {
        $in->errors['terms'] = 'Accept the terms to continue.';
    }
    $in->check();
    throttle('register', 10, 60);
    if (val('SELECT 1 FROM users WHERE email=?', [$data['email']])) {
        fail('Please check the highlighted fields.', ['email' => 'An account with this email already exists. Sign in instead.']);
    }
    $id = tx(static function () use ($data, $pass): int {
        $id = save('users', $data + ['password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
        save('user_points', ['user_id' => $id]);
        if ($data['role'] === 'organization') {
            foreach (all("SELECT id FROM users WHERE role='admin' AND status='active'") as $a) {
                notify((int) $a['id'], 'bi-buildings', 'Organization awaiting approval', "$data[organization_name] has registered.", 'admin/users.php?status=pending');
            }
        } else {
            notify($id, 'bi-flower1', 'Welcome to GreenSphere', 'Submit your first report or join a campaign to start earning green points.', 'user/dashboard.php');
        }
        return $id;
    });
    if ($role === 'organization') {
        ok('Thank you. Your organization will be able to sign in once our team approves it.', 'index.php');
    }
    login_user(one('SELECT * FROM users WHERE id=?', [$id]));
    ok('Your account is ready. Welcome to GreenSphere.', safe_next(is_string($_POST['next'] ?? null) ? $_POST['next'] : '', 'user/dashboard.php'));
}
$title = 'Create account';
require __DIR__ . '/../includes/header.php'; ?>
<section class="auth"><div class="auth-art" style="--img:url('<?= asset('images/seedling.jpg') ?>')"><h2>Every restored place started with one person who cared.</h2></div><div class="auth-form"><div>
  <h1>Create account</h1><p class="text-secondary mb-4">Already registered? <a href="<?= e(url('auth/login.php' . (get_str('next') ? '?next=' . rawurlencode(get_str('next')) : ''))) ?>">Sign in</a></p>
  <?php if (!$open): ?><div class="note"><?= icon('bi-info-circle') ?><span>Registration is closed at the moment. Please check back later.</span></div><?php else: ?>
  <?= form_open('auth/register.php') ?><input type="hidden" name="next" value="<?= e(get_str('next')) ?>">
  <?= field('role', 'Account type', ['type' => 'select', 'options' => ['user' => 'Individual', 'organization' => 'Environmental organization'], 'value' => get_str('type') ?: 'user', 'attrs' => 'data-role-select']) ?>
  <div class="js-org" hidden><?= field('organization_name', 'Organization name', ['required' => false, 'attrs' => 'maxlength="150"', 'hint' => 'Our team approves organizations before they can sign in.']) ?></div>
  <?= field('name', 'Full name', ['attrs' => 'autocomplete="name" minlength="2" maxlength="100"']) . field('email', 'Email', ['type' => 'email', 'attrs' => 'autocomplete="email" maxlength="190"']) ?>
  <?= place_fields() ?>
  <?= field('password', 'Password', ['type' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"', 'hint' => 'At least 8 characters, with a letter and a number.']) . field('password_confirm', 'Repeat password', ['type' => 'password', 'attrs' => 'autocomplete="new-password"']) ?>
  <div class="form-check mb-4"><input class="form-check-input" type="checkbox" name="terms" value="1" id="terms" required><label class="form-check-label" for="terms">I accept the <a href="<?= url('terms.php') ?>">terms</a> and the <a href="<?= url('privacy.php') ?>">privacy policy</a></label><div class="invalid-feedback" data-for="terms"></div></div>
  <?= submit('Create account', 'btn-primary btn-lg w-100') ?></form><?php endif ?>
</div></div></section>
<?php require __DIR__ . '/../includes/footer.php';
