<?php
// Copy to config.local.php (ignored by Git) and edit.
return [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'greensphere_db',
    'DB_USER' => 'root',
    'DB_PASS' => '',
    'DEBUG' => '0',
    // Public address, used for links in emails. Required on a live server.
    'APP_ORIGIN' => 'http://localhost',
    'FORCE_HTTPS' => '0',
    // 1 only when Cloudflare Tunnel runs on this same machine.
    'TRUST_PROXY' => '0',
    // log: write emails to storage/logs/mail.log. smtp: send them. mail: PHP mail().
    'MAIL_MODE' => 'log',
    // Only for smtp. Gmail: smtp.gmail.com, 587, tls, with an app password (not your normal one).
    'SMTP_HOST' => '',
    'SMTP_PORT' => '587',
    'SMTP_SECURE' => 'tls',
    'SMTP_USER' => '',
    'SMTP_PASS' => '',
    'MAIL_FROM' => 'no-reply@greensphere.example',
];
