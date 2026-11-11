<?php

declare(strict_types=1);

namespace Gira\Core;

/** JSON / file / HTML responses with consistent envelopes. */
final class Response
{
    public static function json(mixed $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        echo json_encode(['data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function error(string $message, int $status = 400, array $fields = []): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        $payload = ['message' => $message];
        if ($fields !== []) {
            $payload['fields'] = $fields;
        }
        echo json_encode(['error' => $payload], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** @param array<string,string> $headers */
    public static function html(string $html, int $status = 200, array $headers = []): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'none'; frame-ancestors 'none'; base-uri 'none'");
        foreach ($headers as $name => $value) {
            header("$name: $value");
        }
        echo $html;
        exit;
    }

    public static function file(string $path, string $downloadName, string $mime = 'application/octet-stream'): never
    {
        if (!is_file($path)) {
            self::notFound();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._ -]/', '_', $downloadName) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    public static function stream(string $path, string $mime): never
    {
        if (!is_file($path)) {
            self::notFound();
        }
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public static function notFound(string $message = 'The requested resource was not found.'): never
    {
        self::error($message, 404);
    }
}
