<?php
/**
 * Lightweight Pure-PHP SMTP Mailer (Gmail STARTTLS / SSL)
 * Reads SMTP_HOST, SMTP_PORT, SMTP_ENCRYPTION, SMTP_USER, SMTP_PASS, SMTP_FROM_NAME from .env
 */

if (!function_exists('nwp_smtp_read_response')) {
    function nwp_smtp_read_response($socket): string {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    }
}

if (!function_exists('nwp_smtp_cmd')) {
    function nwp_smtp_cmd($socket, string $cmd, array $expectedCodes, ?string &$errorOut = null): bool {
        if ($cmd !== '') {
            fwrite($socket, $cmd . "\r\n");
        }
        $resp = nwp_smtp_read_response($socket);
        $code = (int)substr(trim($resp), 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            $errorOut = 'SMTP error (' . $code . '): ' . trim($resp);
            return false;
        }
        return true;
    }
}

if (!function_exists('nwp_send_smtp_mail')) {
    /**
     * Send an email via authenticated SMTP (Gmail App Password).
     */
    function nwp_send_smtp_mail(string $toEmail, string $subject, string $htmlBody, string $textBody = '', ?string &$errorOut = null): bool {
        $host = trim((string)(getenv('SMTP_HOST') ?: 'smtp.gmail.com'));
        $port = (int)(getenv('SMTP_PORT') ?: 587);
        $enc  = strtolower(trim((string)(getenv('SMTP_ENCRYPTION') ?: 'tls')));
        $user = trim((string)(getenv('SMTP_USER') ?: ''));
        $pass = preg_replace('/\s+/', '', (string)(getenv('SMTP_PASS') ?: ''));
        $fromName = trim((string)(getenv('SMTP_FROM_NAME') ?: 'Provincial Treasury NWP'));

        if ($user === '' || $pass === '') {
            $errorOut = 'SMTP_USER or SMTP_PASS is not configured in .env.';
            return false;
        }
        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            $errorOut = 'Invalid recipient email address.';
            return false;
        }

        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $ctx = stream_context_create([
            'ssl' => [
                'verify_peer'       => true,
                'verify_peer_name'  => true,
                'allow_self_signed' => false,
            ]
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$socket) {
            $errorOut = "SMTP connection failed: $errstr ($errno)";
            return false;
        }
        stream_set_timeout($socket, 15);

        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        if (!nwp_smtp_cmd($socket, '', [220], $errorOut)) {
            fclose($socket);
            return false;
        }
        if (!nwp_smtp_cmd($socket, 'EHLO ' . $ehloHost, [250], $errorOut)) {
            fclose($socket);
            return false;
        }

        if ($enc === 'tls') {
            if (!nwp_smtp_cmd($socket, 'STARTTLS', [220], $errorOut)) {
                fclose($socket);
                return false;
            }
            $cryptoOk = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT);
            if (!$cryptoOk) {
                $errorOut = 'Failed to enable STARTTLS encryption.';
                fclose($socket);
                return false;
            }
            if (!nwp_smtp_cmd($socket, 'EHLO ' . $ehloHost, [250], $errorOut)) {
                fclose($socket);
                return false;
            }
        }

        if (!nwp_smtp_cmd($socket, 'AUTH LOGIN', [334], $errorOut) ||
            !nwp_smtp_cmd($socket, base64_encode($user), [334], $errorOut) ||
            !nwp_smtp_cmd($socket, base64_encode($pass), [235], $errorOut)) {
            fclose($socket);
            return false;
        }

        if (!nwp_smtp_cmd($socket, 'MAIL FROM:<' . $user . '>', [250], $errorOut) ||
            !nwp_smtp_cmd($socket, 'RCPT TO:<' . $toEmail . '>', [250, 251], $errorOut) ||
            !nwp_smtp_cmd($socket, 'DATA', [354], $errorOut)) {
            fclose($socket);
            return false;
        }

        $boundary = 'nwp_' . bin2hex(random_bytes(12));
        if ($textBody === '') {
            $textBody = trim(strip_tags($htmlBody));
        }

        $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
        $encodedSubject  = '=?UTF-8?B?' . base64_encode($subject) . '?=';

        $headers = [
            'Date: ' . date('r'),
            'From: ' . $encodedFromName . ' <' . $user . '>',
            'To: <' . $toEmail . '>',
            'Subject: ' . $encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];

        $body = "--{$boundary}\r\n"
              . "Content-Type: text/plain; charset=UTF-8\r\n"
              . "Content-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($textBody)) . "\r\n"
              . "--{$boundary}\r\n"
              . "Content-Type: text/html; charset=UTF-8\r\n"
              . "Content-Transfer-Encoding: base64\r\n\r\n"
              . chunk_split(base64_encode($htmlBody)) . "\r\n"
              . "--{$boundary}--\r\n";

        // Dot-stuff lines beginning with a period per RFC 5321
        $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        $message = preg_replace('/^\./m', '..', $message);

        fwrite($socket, $message . "\r\n.\r\n");
        if (!nwp_smtp_cmd($socket, '', [250], $errorOut)) {
            fclose($socket);
            return false;
        }

        @fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return true;
    }
}
