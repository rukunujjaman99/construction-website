<?php
namespace App\Core;

/** Sends mail through the SMTP server from Settings, or PHP mail() when none is set. */
final class Mailer
{
    public static function send(string $to, string $subject, string $body, string $replyTo = ''): void
    {
        $to = self::address($to);
        $host = trim(setting('smtp_host'));
        $from = setting('mail_from') ?: (setting('smtp_user') ?: setting('email'));
        $from = self::address($from);
        $headers = [
            'From: ' . self::encode(setting('site_short', 'Website')) . " <$from>",
            'MIME-Version: 1.0', 'Content-Type: text/plain; charset=utf-8', 'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $headers[] = "Reply-To: <$replyTo>";
        $data = chunk_split(base64_encode($body));

        if ($host === '') {
            if (!function_exists('mail') || !@mail($to, self::encode($subject), $data, implode("\r\n", $headers)))
                throw new \RuntimeException('This server cannot send mail by itself. Add an SMTP server.');
            return;
        }
        $port = (int)setting('smtp_port', '587');
        $secure = setting('smtp_secure', 'tls');
        $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $errno, $err, 10);
        if (!$fp) throw new \RuntimeException("Could not connect to $host:$port. $err");
        stream_set_timeout($fp, 10);
        try {
            self::say($fp, null, 220);
            self::say($fp, 'EHLO website', 250);
            if ($secure === 'tls') {
                self::say($fp, 'STARTTLS', 220);
                if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new \RuntimeException('TLS connection failed.');
                self::say($fp, 'EHLO website', 250);
            }
            if (setting('smtp_user') !== '') {
                self::say($fp, 'AUTH LOGIN', 334);
                self::say($fp, base64_encode(setting('smtp_user')), 334);
                self::say($fp, base64_encode(setting('smtp_pass')), 235);
            }
            self::say($fp, "MAIL FROM:<$from>", 250);
            self::say($fp, "RCPT TO:<$to>", 250);
            self::say($fp, 'DATA', 354);
            $message = implode("\r\n", ['To: <' . $to . '>', 'Subject: ' . self::encode($subject), 'Date: ' . date('r'), ...$headers]) . "\r\n\r\n" . $data;
            self::say($fp, $message . "\r\n.", 250);
            fwrite($fp, "QUIT\r\n");
        } finally { fclose($fp); }
    }
    private static function say($fp, ?string $line, int $expect): void
    {
        if ($line !== null) fwrite($fp, $line . "\r\n");
        $reply = '';
        while (($part = fgets($fp, 1024)) !== false) {
            $reply .= $part;
            if (strlen($part) < 4 || $part[3] === ' ') break;
        }
        if ((int)substr($reply, 0, 3) !== $expect) throw new \RuntimeException('Mail server said: ' . trim($reply ?: 'no answer'));
    }
    private static function address(string $a): string
    {
        $a = trim($a);
        if (!filter_var($a, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException("Not a valid email address: $a");
        return $a;
    }
    private static function encode(string $s): string { return '=?UTF-8?B?' . base64_encode(str_replace(["\r", "\n"], ' ', $s)) . '?='; }
}
