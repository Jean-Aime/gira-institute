<?php

declare(strict_types=1);

namespace Gira\Services;

use RuntimeException;

final class Mailer
{
    public static function isConfigured(): bool
    {
        return trim(env('SMTP_HOST')) !== ''
            && filter_var(trim(env('SMTP_FROM')), FILTER_VALIDATE_EMAIL) !== false;
    }

    public static function sendCode(string $to, string $code, string $purpose): void
    {
        if (!self::isConfigured()) {
            throw new RuntimeException('SMTP_HOST and a valid SMTP_FROM address are required.');
        }
        if (!in_array($purpose, ['email_verification', 'password_reset'], true)) {
            throw new RuntimeException('The email code purpose is invalid.');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('The recipient email address is invalid.');
        }

        $subject = $purpose === 'email_verification'
            ? 'Verify your GLOBAL Institute account'
            : 'Reset your GLOBAL Institute password';
        $message = $purpose === 'email_verification'
            ? "Your GLOBAL Institute email verification code is: $code\n\nThis code expires in 15 minutes. If you did not create an account, you can ignore this message."
            : "Your GLOBAL Institute password reset code is: $code\n\nThis code expires in 15 minutes. If you did not request a password reset, you can ignore this message.";

        self::send($to, $subject, $message);
    }

    public static function sendMessage(string $to, string $subject, string $message): void
    {
        if (!self::isConfigured()) {
            throw new RuntimeException('SMTP_HOST and a valid SMTP_FROM address are required.');
        }
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('The recipient email address is invalid.');
        }
        if (trim($subject) === '' || trim($message) === '') {
            throw new RuntimeException('An email subject and message are required.');
        }

        self::send($to, $subject, $message);
    }

    private static function send(string $to, string $subject, string $message): void
    {
        $host = trim(env('SMTP_HOST'));
        $port = (int) env('SMTP_PORT', '587');
        $encryption = strtolower(trim(env('SMTP_ENCRYPTION', 'tls')));
        $username = env('SMTP_USER');
        $password = env('SMTP_PASS');
        $from = trim(env('SMTP_FROM'));
        $fromName = trim(preg_replace('/[\r\n]+/', ' ', env('SMTP_FROM_NAME', 'GLOBAL Institute')) ?? 'GLOBAL Institute');

        if (!preg_match('/^[A-Za-z0-9.-]+$/', $host) || $port < 1 || $port > 65535) {
            throw new RuntimeException('SMTP_HOST or SMTP_PORT is invalid.');
        }
        if (!in_array($encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('SMTP_ENCRYPTION must be tls or ssl.');
        }
        if (($username === '') !== ($password === '')) {
            throw new RuntimeException('Both SMTP_USER and SMTP_PASS must be configured together.');
        }

        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $host,
                'SNI_enabled' => true,
            ],
        ]);
        $scheme = $encryption === 'ssl' ? 'ssl' : 'tcp';
        $socket = @stream_socket_client(
            "$scheme://$host:$port",
            $errorNumber,
            $errorMessage,
            10,
            STREAM_CLIENT_CONNECT,
            $context
        );
        if (!is_resource($socket)) {
            throw new RuntimeException("SMTP connection failed ($errorNumber): $errorMessage.");
        }

        stream_set_timeout($socket, 10);
        try {
            self::expect($socket, [220]);
            $appHost = parse_url(APP_URL, PHP_URL_HOST) ?: 'localhost';
            $hello = preg_match('/^[A-Za-z0-9.-]+$/', $appHost) ? $appHost : 'localhost';
            self::command($socket, "EHLO $hello", [250]);

            if ($encryption === 'tls') {
                self::command($socket, 'STARTTLS', [220]);
                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('SMTP TLS negotiation failed.');
                }
                self::command($socket, "EHLO $hello", [250]);
            }

            if ($username !== '') {
                self::command($socket, 'AUTH LOGIN', [334]);
                self::command($socket, base64_encode($username), [334]);
                self::command($socket, base64_encode($password), [235]);
            }

            self::command($socket, "MAIL FROM:<$from>", [250]);
            self::command($socket, "RCPT TO:<$to>", [250, 251]);
            self::command($socket, 'DATA', [354]);

            $senderName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $subjectHeader = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
            $headers = [
                "From: $senderName <$from>",
                "To: <$to>",
                "Subject: $subjectHeader",
                'Date: ' . date(DATE_RFC2822),
                'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . $domain . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ];
            $body = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $message);
            $body = preg_replace('/^\./m', '..', $body) ?? $body;
            self::write($socket, $body . "\r\n.\r\n");
            self::expect($socket, [250]);
        } finally {
            fclose($socket);
        }
    }

    /** @param resource $socket @param list<int> $expected */
    private static function command($socket, string $command, array $expected): string
    {
        self::write($socket, $command . "\r\n");
        // Never echo credentials: the AUTH exchange sends base64 of the username
        // and password, so those steps are reported generically.
        $verb = strtoupper((string) strtok($command, ' '));
        $stage = preg_match('/^[A-Z]+$/', $verb) === 1 && $verb !== 'AUTH' ? $verb : 'AUTH credentials';
        return self::expect($socket, $expected, $stage);
    }

    /** @param resource $socket @param list<int> $expected */
    private static function expect($socket, array $expected, string $stage = 'greeting'): string
    {
        $response = '';
        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                throw new RuntimeException('The SMTP server closed the connection unexpectedly.');
            }
            $response .= $line;
        } while (strlen($line) >= 4 && $line[3] === '-');

        $status = (int) substr($line, 0, 3);
        if (!in_array($status, $expected, true)) {
            $detail = trim(preg_replace('/\s+/', ' ', (string) substr($line, 4)) ?? '');
            throw new RuntimeException(sprintf(
                'SMTP rejected %s (status %d): %s',
                $stage,
                $status,
                $detail !== '' ? $detail : 'no detail supplied by the server'
            ));
        }
        return $response;
    }

    /** @param resource $socket */
    private static function write($socket, string $data): void
    {
        while ($data !== '') {
            $written = fwrite($socket, $data);
            if ($written === false || $written === 0) {
                throw new RuntimeException('Could not write to the SMTP server.');
            }
            $data = substr($data, $written);
        }
    }
}
