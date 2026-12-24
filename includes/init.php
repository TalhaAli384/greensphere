<?php
/** Loaded first by every page, action and API endpoint. */
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/database.php';
require __DIR__ . '/functions.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/auth-check.php';
require __DIR__ . '/domain.php';
require __DIR__ . '/components.php';
require __DIR__ . '/places.php';

set_exception_handler(static function (Throwable $ex): void {
    error_log((string) $ex);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $ex->getMessage() . PHP_EOL);
        exit(1);
    }
    if (is_ajax()) {
        json_out(['ok' => false, 'message' => 'Something went wrong. Please try again.'], 500);
    }
    http_response_code(500);
    $detail = APP_DEBUG ? (string) $ex : '';
    require __DIR__ . '/views/fatal.php';
});

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(), microphone=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; font-src 'self' data:; img-src 'self' data: blob: https://tile.openstreetmap.org; connect-src 'self' https://nominatim.openstreetmap.org; frame-src https://www.youtube-nocookie.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    if (IS_HTTPS) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    ob_start();
    start_session();
    if (user()) {
        header('Cache-Control: no-store');
    }
}
