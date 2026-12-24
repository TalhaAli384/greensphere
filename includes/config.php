<?php
/**
 * Application configuration.
 * Defaults suit XAMPP (root user, empty password). To override, copy
 * config.local.example.php to config.local.php or set environment variables.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Karachi');
mb_internal_encoding('UTF-8');

function cfg(string $key, string $default = ''): string
{
    static $local = null;
    $local ??= is_file(__DIR__ . '/config.local.php') ? require __DIR__ . '/config.local.php' : [];
    if (isset($local[$key])) {
        return (string) $local[$key];
    }
    $env = getenv('GS_' . $key);
    return $env === false ? $default : $env;
}

define('APP_NAME', 'GreenSphere');
define('APP_DEBUG', cfg('DEBUG', '0') === '1');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php-error.log');

/** Folder the app is served from: "" at a domain root, "/GreenSphere" under htdocs. */
define('BASE_PATH', (static function (): string {
    $root = str_replace('\\', '/', (string) realpath(ROOT));
    $doc = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    if ($doc !== '' && stripos($root . '/', $doc . '/') === 0) {
        return implode('/', array_map('rawurlencode', explode('/', substr($root, strlen($doc)))));
    }
    return '';
})());

// Set TRUST_PROXY to 1 only when a proxy such as Cloudflare Tunnel runs on this same machine
define('VIA_PROXY', cfg('TRUST_PROXY', '0') === '1' && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && isset($_SERVER['HTTP_CF_CONNECTING_IP']));
define('CLIENT_IP', VIA_PROXY ? $_SERVER['HTTP_CF_CONNECTING_IP'] : ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
define('IS_HTTPS', (VIA_PROXY && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ||  (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || cfg('FORCE_HTTPS', '0') === '1');
