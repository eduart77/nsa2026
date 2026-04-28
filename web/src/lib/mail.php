<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/**
 * Tiny SMTP sender for MailPit-style dev SMTP servers (no auth, no TLS).
 * Returns true on success, throws RuntimeException on protocol errors.
 *
 * 0.5p mail server + 0.5p registration confirmation via email.
 */
function send_mail(string $to, string $subject, string $bodyHtml): bool {
    $host = env('SMTP_HOST', 'mailpit');
    $port = (int) env('SMTP_PORT', '1025');
    $from = env('SMTP_FROM', 'no-reply@nsa.local');

    $sock = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 5);
    if (!$sock) {
        throw new RuntimeException("SMTP connect failed: {$errstr} ({$errno})");
    }
    stream_set_timeout($sock, 5);

    $expect = function (string $code) use ($sock): string {
        $line = '';
        while (!feof($sock)) {
            $line = fgets($sock, 1024);
            if ($line === false) {
                throw new RuntimeException('SMTP read failure');
            }
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        if (strpos($line, $code) !== 0) {
            throw new RuntimeException("SMTP unexpected reply: {$line}");
        }
        return $line;
    };
    $cmd = function (string $line) use ($sock): void {
        fwrite($sock, $line . "\r\n");
    };

    $expect('220');
    $cmd('EHLO nsa.local');           $expect('250');
    $cmd("MAIL FROM:<{$from}>");      $expect('250');
    $cmd("RCPT TO:<{$to}>");          $expect('250');
    $cmd('DATA');                     $expect('354');

    $headers  = "From: {$from}\r\n";
    $headers .= "To: {$to}\r\n";
    $headers .= "Subject: {$subject}\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Date: " . date('r') . "\r\n";

    fwrite($sock, $headers . "\r\n" . $bodyHtml . "\r\n.\r\n");
    $expect('250');

    $cmd('QUIT'); fclose($sock);
    return true;
}
