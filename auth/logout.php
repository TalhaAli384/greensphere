<?php
require __DIR__ . '/../includes/init.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid()) {
    session_regenerate_id(true);
    $_SESSION = [];
    flash('success', 'You are signed out.');
}
redirect('index.php');
