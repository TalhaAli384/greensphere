<?php
/**
 * Outgoing email. MAIL_MODE in config.local.php decides how it is sent:
 *   log   write to storage/logs/mail.log (default)
 *   smtp  send through SMTP_HOST, for example Gmail, Brevo or Mailtrap
 *   mail  PHP mail(), on hosts that provide it
 */
declare(strict_types=1);

function send_mail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $from = cfg('MAIL_FROM', 'no-reply@greensphere.example');
    try {
        switch (cfg('MAIL_MODE', 'log')) {
            case 'smtp':
                smtp_send($from, $to, $subject, $body);
                return true;
            case 'mail':
                return mail($to, $subject, $body, ['From' => $from, 'Content-Type' => 'text/plain; charset=utf-8']);
            default:
                return file_put_contents(ROOT . '/storage/logs/mail.log', '[' . date('c') . "] To: $to\nSubject: $subject\n\n$body\n---\n", FILE_APPEND | LOCK_EX) !== false;
        }
    } catch (RuntimeException $ex) {
        // A mail problem must not break the page; the reason is in the error log
        error_log('Email not sent: ' . $ex->getMessage());
        return false;
    }
}

function smtp_send(string $from, string $to, string $subject, string $body): void
{
    $host = cfg('SMTP_HOST', '127.0.0.1');
    $secure = cfg('SMTP_SECURE', 'tls'); // tls (port 587), ssl (port 465) or none
    $s = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . cfg('SMTP_PORT', '587'), $no, $err, 8);
    if (!$s) {
        throw new RuntimeException("cannot connect to $host: $err");
    }
    stream_set_timeout($s, 10);
    $say = static function (?string $line, int $expect) use ($s): void {
        if ($line !== null) {
            fwrite($s, $line . "\r\n");
        }
        do {
            $reply = fgets($s, 1024);
        } while ($reply !== false && isset($reply[3]) && $reply[3] === '-');
        if ($reply === false || (int) $reply !== $expect) {
            throw new RuntimeException('server answered ' . trim((string) $reply));
        }
    };
    try {
        $say(null, 220);
        $say('EHLO greensphere', 250);
        if ($secure === 'tls') {
            $say('STARTTLS', 220);
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('secure connection failed');
            }
            $say('EHLO greensphere', 250);
        }
        if (cfg('SMTP_USER') !== '') {
            $say('AUTH LOGIN', 334);
            $say(base64_encode(cfg('SMTP_USER')), 334);
            $say(base64_encode(cfg('SMTP_PASS')), 235);
        }
        $say("MAIL FROM:<$from>", 250);
        $say("RCPT TO:<$to>", 250);
        $say('DATA', 354);
        $say(implode("\r\n", [
            'Date: ' . date('r'), 'From: ' . APP_NAME . " <$from>", "To: <$to>", 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@greensphere>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=utf-8', 'Content-Transfer-Encoding: base64',
            '', rtrim(chunk_split(base64_encode($body))), '.',
        ]), 250);
        fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}
