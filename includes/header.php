<?php
/**
 * Document head and top of page. Pages may set before including:
 *   $title, $desc, $layout ('public'|'app'), $over (nav over hero), $libs (map|charts|swiper)
 */
$layout ??= 'public';
$libs ??= [];
$over ??= false;
$desc ??= 'Report environmental problems, join campaigns and find recycling centers with GreenSphere.';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? '') === '' ? APP_NAME . ' | Protect Nature. Empower Communities.' : "$title | " . APP_NAME) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta name="csrf" content="<?= csrf_token() ?>">
<meta name="base" content="<?= e(url()) ?>">
<meta name="theme-color" content="#14532D">
<link rel="icon" type="image/svg+xml" href="<?= asset('icons/logo.svg') ?>">
<link rel="preload" href="<?= e(url('assets/vendor/fonts/inter.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= asset('vendor/icons/bootstrap-icons.min.css') ?>">
<?php if ($layout === 'public'): ?><link rel="stylesheet" href="<?= asset('vendor/aos/aos.css') ?>">
<noscript><style>[data-aos]{opacity:1!important;transform:none!important}</style></noscript><?php endif ?>
<?php if (in_array('map', $libs, true)): ?><link rel="stylesheet" href="<?= asset('vendor/leaflet/leaflet.css') ?>"><?php endif ?>
<?php if (in_array('swiper', $libs, true)): ?><link rel="stylesheet" href="<?= asset('vendor/swiper/swiper-bundle.min.css') ?>"><?php endif ?>
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
</head>
<body class="<?= $layout ?><?= $over ? ' nav-over' : '' ?>"<?= user() ? ' data-user="1"' : '' ?>>
<a class="skip" href="#main">Skip to content</a>
<?php
// Own scope, so menu variables cannot overwrite the page's
(static function (string $file): void {
    require $file;
})(__DIR__ . ($layout === 'app' ? '/sidebar.php' : '/navbar.php'));
foreach ($_SESSION['flash'] ?? [] as $f) {
    echo '<div class="js-flash" data-type="' . e($f['type']) . '" role="status">' . e($f['message']) . '</div>';
}
unset($_SESSION['flash']);
