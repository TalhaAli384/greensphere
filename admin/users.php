<?php
require __DIR__ . '/../includes/init.php';
require_login('admin');
$roles = ['user' => 'Individual', 'organization' => 'Organization', 'moderator' => 'Moderator', 'admin' => 'Administrator'];
$states = ['active' => 'Active', 'pending' => 'Pending', 'suspended' => 'Suspended'];
[$w, $p] = admin_where(['u.name', 'u.email', 'u.organization_name', 'u.city'], ['role' => ['u.role', array_keys($roles)], 'status' => ['u.status', array_keys($states)]]);
$res = paged('SELECT u.*, COALESCE(p.total_points,0) points FROM users u LEFT JOIN user_points p ON p.user_id=u.id', 'users u', $w, $p, "u.status='pending' DESC, u.created_at DESC", 10);
$title = 'Users';
$text = 'Approve organizations, change roles and suspend accounts.';
$button = add_button('user', 'New user');
$statuses = ['role' => ['' => 'All roles'] + $roles, 'status' => ['' => 'Any status'] + $states];
$heads = ['Person', 'Role', 'Points', 'Joined', 'Status'];
$empty = 'No accounts match these filters.';
$row = static fn(array $u): array => [two($u['name'], $u['email'] . ($u['organization_name'] ? " · $u[organization_name]" : '')), e($roles[$u['role']]), e($u['points']), e(day($u['created_at'])), badge($states[$u['status']]),
    edit_button('user', array_intersect_key($u, array_flip(['id', 'name', 'email', 'role', 'status', 'organization_name']))) . ((int) $u['id'] === uid() ? '' : delete_button('user', (int) $u['id'], 'The account, its registrations, comments and points will be permanently deleted. Reports stay without a name.'))];
require ROOT . '/includes/views/admin-list.php';
echo modal_open('user', 'User account', 'actions/user-save.php') . field('name', 'Full name', ['attrs' => 'minlength="2" maxlength="100"']) . field('email', 'Email', ['type' => 'email']) . '<div class="row g-3"><div class="col-6">' . field('role', 'Role', ['type' => 'select', 'options' => $roles, 'attrs' => 'data-role-select']) . '</div><div class="col-6">' . field('status', 'Status', ['type' => 'select', 'options' => $states]) . '</div></div><div class="js-org" hidden>' . field('organization_name', 'Organization name', ['required' => false]) . '</div><div class="js-new-only">' . field('password', 'Password', ['type' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"', 'hint' => 'At least 8 characters, with a letter and a number.']) . field('password_confirm', 'Repeat password', ['type' => 'password', 'attrs' => 'autocomplete="new-password"']) . '</div>' . modal_close('Save account');
require __DIR__ . '/../includes/footer.php';
