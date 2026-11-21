<?php

declare(strict_types=1);

namespace Gira\Core;

/** Session-bound CSRF tokens for every state-changing request. */
final class Csrf
{
    public const HEADER = 'X-CSRF-Token';

    public static function token(): string
    {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function rotate(): string
    {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }

    public static function requireValid(): void
    {
        if (in_array(Request::method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $expected = $_SESSION['csrf_token'] ?? null;
        $provided = Request::header(self::HEADER) ?? Request::string('_token');
        if (!is_string($expected) || $expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            Response::error('Your session security token is missing or expired. Refresh the page and try again.', 403);
        }
    }
}
