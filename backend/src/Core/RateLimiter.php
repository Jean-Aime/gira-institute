<?php

declare(strict_types=1);

namespace Gira\Core;

/** Coarse-grained protection for the sign-in endpoint using the existing log table. */
final class RateLimiter
{
    private const WINDOW_MINUTES = 15;
    private const MAX_FAILURES = 8;

    public static function tooManyLoginAttempts(string $email, string $ip): bool
    {
        $count = Database::scalar(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0 AND attempted_at > (NOW() - INTERVAL ? MINUTE)
               AND (LOWER(email) = LOWER(?) OR ip_address = ?)',
            [self::WINDOW_MINUTES, $email, $ip]
        );
        return (int) $count >= self::MAX_FAILURES;
    }

    public static function recordLoginAttempt(string $email, string $ip, bool $success): void
    {
        try {
            Database::insert('login_attempts', [
                'email' => mb_substr($email, 0, 255),
                'ip_address' => mb_substr($ip, 0, 45),
                'success' => $success ? 1 : 0,
                'attempted_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            error_log('Could not record login attempt: ' . $e->getMessage());
        }
    }

    /**
     * Simple per-session throttle for write-heavy public endpoints (contact,
     * support, analytics). Not a substitute for an edge rate limiter.
     */
    public static function throttle(string $bucket, int $maxPerMinute): void
    {
        $now = time();
        $state = $_SESSION['throttle'][$bucket] ?? ['start' => $now, 'count' => 0];
        if ($now - (int) $state['start'] >= 60) {
            $state = ['start' => $now, 'count' => 0];
        }
        $state['count'] = (int) $state['count'] + 1;
        $_SESSION['throttle'][$bucket] = $state;
        if ($state['count'] > $maxPerMinute) {
            Response::error('Too many requests. Please wait a moment before trying again.', 429);
        }
    }
}
