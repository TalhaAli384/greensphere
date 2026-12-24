<?php
/** Sessions, the current user and role checks. */
declare(strict_types=1);

const STAFF = ['admin', 'moderator'];

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('GREENSPHERE');
    session_set_cookie_params(['lifetime' => 0, 'path' => BASE_PATH . '/', 'secure' => IS_HTTPS, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    if (isset($_SESSION['uid'], $_SESSION['seen']) && time() - $_SESSION['seen'] > 7200) {
        unset($_SESSION['uid']);
        flash('info', 'You were signed out after two hours without activity.');
    }
    $_SESSION['seen'] = time();
}

/** Loaded fresh on each request, so suspending an account takes effect at once. */
function user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $row = one("SELECT * FROM users WHERE id=? AND status='active'", [$_SESSION['uid']]);
            if ($row && (int) $row['session_version'] === ($_SESSION['ver'] ?? 0)) {
                unset($row['password_hash']);
                $user = $row;
            } else {
                unset($_SESSION['uid'], $_SESSION['ver']);
            }
        }
    }
    return $user;
}
function uid(): int
{
    return (int) (user()['id'] ?? 0);
}
function has_role(string ...$roles): bool
{
    return user() !== null && in_array(user()['role'], $roles, true);
}
function is_staff(): bool
{
    return has_role(...STAFF);
}

function login_user(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $row['id'];
    $_SESSION['ver'] = (int) $row['session_version'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    q('UPDATE users SET last_login_at=NOW() WHERE id=?', [$row['id']]);
}

function home_for(array $u): string
{
    return in_array($u['role'], STAFF, true) ? 'admin/dashboard.php' : 'user/dashboard.php';
}

/** Guard for pages, actions and APIs. With no roles, any signed-in user passes. */
function require_login(string ...$roles): array
{
    $u = user();
    if (!$u) {
        if (is_ajax()) {
            json_out(['ok' => false, 'message' => 'Please sign in to continue.', 'redirect' => url('auth/login.php')], 401);
        }
        $here = $_SERVER['REQUEST_METHOD'] === 'GET' ? substr($_SERVER['REQUEST_URI'], strlen(BASE_PATH) + 1) : '';
        redirect('auth/login.php' . ($here !== '' ? '?next=' . rawurlencode($here) : ''));
    }
    if ($roles && !in_array($u['role'], $roles, true)) {
        abort(403);
    }
    return $u;
}
