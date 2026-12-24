<?php
/** Usage: php database/create-admin.php "Full Name" email@example.com  (prompts for the password) */
if (PHP_SAPI !== 'cli') {
    exit;
}
require __DIR__ . '/../includes/init.php';
[$name, $email] = [$argv[1] ?? '', strtolower($argv[2] ?? '')];
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit('Usage: php database/create-admin.php "Full Name" email@example.com' . PHP_EOL);
}
echo 'Password (visible while typing): ';
$pass = trim((string) fgets(STDIN));
if (strlen($pass) < 8 || strlen($pass) > 72 || !preg_match('/\p{L}/u', $pass) || !preg_match('/\d/', $pass)) {
    exit('Use 8 to 72 characters with a letter and a number.' . PHP_EOL);
}
if (val('SELECT 1 FROM users WHERE email=?', [$email])) {
    exit('That email is already registered.' . PHP_EOL);
}
$id = save('users', ['name' => $name, 'email' => $email, 'role' => 'admin', 'password_hash' => password_hash($pass, PASSWORD_DEFAULT)]);
save('user_points', ['user_id' => $id]);
echo 'Administrator created.' . PHP_EOL;
