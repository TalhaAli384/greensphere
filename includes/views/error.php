<?php
$copy = [
    403 => ['This area is off limits', 'Your account does not have access to this page.'],
    404 => ['This path leads nowhere', 'The page may have moved, or the address may be mistyped.'],
    405 => ['That did not work', 'This address only accepts form submissions.'],
][$error_code] ?? ['Something went wrong', 'Please try again in a moment.'];
$title = $copy[0];
$layout = 'public';
require ROOT . '/includes/header.php'; ?>
<section class="err"><div><p class="err-code"><?= (int) $error_code ?></p><h1><?= e($copy[0]) ?></h1><p><?= e($copy[1]) ?></p><a class="btn btn-lime" href="<?= url('index.php') ?>">Go to the homepage</a> <a class="btn btn-ghost" href="<?= url('reports.php') ?>">Browse reports</a></div></section>
<?php require ROOT . '/includes/footer.php';
