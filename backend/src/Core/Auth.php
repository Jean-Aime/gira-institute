<?php

declare(strict_types=1);

namespace Gira\Core;

/**
 * PHP session authentication and role-based access control.
 *
 * Database roles are student | manager | admin (the pre-existing institution
 * schema). "Administrator" in the specification maps to `admin`.
 */
final class Auth
{
    public const ROLE_STUDENT = 'student';
    public const ROLE_MANAGER = 'manager';
    public const ROLE_ADMIN = 'admin';

    /** Permission keys managers can be granted. Administrators hold all of them. */
    public const PERMISSIONS = [
        'manage_courses',
        'manage_categories',
        'manage_services',
        'manage_products',
        'manage_publications',
        'manage_banners',
        'manage_team',
        'manage_videos',
        'manage_resources',
        'manage_zoom',
        'manage_students',
        'manage_enrollments',
        'manage_orders',
        'manage_product_orders',
        'manage_service_requests',
        'manage_payments',
        'view_analytics',
        'manage_settings',
        'manage_managers',
        'manage_messages',
        'chat',
    ];

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function boot(): void
    {
        if (PHP_SAPI === 'cli' || session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Keep PHP's garbage collector aligned with the application's idle
        // lifetime. The default gc_maxlifetime (24 minutes) can otherwise
        // delete a still-valid session long before SESSION_LIFETIME.
        ini_set('session.gc_maxlifetime', (string) SESSION_LIFETIME);
        // Reject attacker-supplied session identifiers and keep the cookie out
        // of scripts. Login additionally regenerates the identifier.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path' => '/',
            'domain' => '',
            'secure' => SESSION_SECURE || Request::isSecure(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        // Idle session expiry.
        if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > SESSION_LIFETIME) {
            self::destroySession();
        }
        $_SESSION['last_activity'] = time();
    }

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) && !ctype_digit((string) $id)) {
            return self::$user = null;
        }
        $row = Database::one(
            'SELECT id, username, email, role, full_name, first_name, last_name, phone, bio,
                    user_type, is_approved, is_active, email_verified, created_at
             FROM users WHERE id = ? LIMIT 1',
            [(int) $id]
        );
        if (
            !$row
            || (int) $row['is_active'] !== 1
            || (
                $row['role'] === self::ROLE_STUDENT
                && (int) $row['email_verified'] !== 1
            )
        ) {
            unset($_SESSION['user_id']);
            return self::$user = null;
        }
        self::$user = self::present($row);
        return self::$user;
    }

    /** @param array<string,mixed> $row */
    public static function present(array $row): array
    {
        $permissions = [];
        if ($row['role'] === self::ROLE_ADMIN) {
            $permissions = self::PERMISSIONS;
        } elseif ($row['role'] === self::ROLE_MANAGER) {
            $stored = Database::scalar('SELECT permissions FROM managers WHERE user_id = ? LIMIT 1', [(int) $row['id']]);
            $decoded = is_string($stored) ? json_decode($stored, true) : null;
            $permissions = is_array($decoded)
                ? array_values(array_intersect(self::PERMISSIONS, array_map('strval', $decoded)))
                : [];
        }

        $fullName = trim((string) ($row['full_name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim(((string) ($row['first_name'] ?? '')) . ' ' . ((string) ($row['last_name'] ?? '')));
        }

        return [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'email' => (string) $row['email'],
            'full_name' => $fullName !== '' ? $fullName : 'GLOBAL member',
            'first_name' => $row['first_name'] !== null ? (string) $row['first_name'] : null,
            'last_name' => $row['last_name'] !== null ? (string) $row['last_name'] : null,
            'phone' => $row['phone'] !== null ? (string) $row['phone'] : null,
            'bio' => $row['bio'] !== null ? (string) $row['bio'] : null,
            'role' => (string) $row['role'],
            'user_type' => (string) ($row['user_type'] ?? 'student'),
            'permissions' => $permissions,
            'is_active' => (int) $row['is_active'] === 1,
            'created_at' => (string) $row['created_at'],
        ];
    }

    public static function login(string $email, string $password): array
    {
        $ip = Request::ip();
        if (RateLimiter::tooManyLoginAttempts($email, $ip)) {
            Response::error('Too many sign-in attempts. Please wait 15 minutes and try again.', 429);
        }

        $row = Database::one(
            'SELECT id, username, email, password, role, full_name, first_name, last_name, phone, bio,
                    user_type, is_approved, is_active, email_verified, created_at
             FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1',
            [$email]
        );

        if (!$row || !password_verify($password, (string) $row['password'])) {
            RateLimiter::recordLoginAttempt($email, $ip, false);
            Response::error('The email or password is incorrect.', 401);
        }
        if ((int) $row['is_active'] !== 1) {
            RateLimiter::recordLoginAttempt($email, $ip, false);
            Response::error('This account is inactive. Please contact the institute.', 403);
        }
        if ($row['role'] === self::ROLE_STUDENT && (int) $row['email_verified'] !== 1) {
            RateLimiter::recordLoginAttempt($email, $ip, false);
            Response::error(
                'Please verify your email address before signing in.',
                403,
                ['email' => 'Request a verification code if you need a new one.']
            );
        }

        RateLimiter::recordLoginAttempt($email, $ip, true);

        if (password_needs_rehash((string) $row['password'], PASSWORD_DEFAULT)) {
            Database::execute('UPDATE users SET password = ? WHERE id = ?', [
                password_hash($password, PASSWORD_DEFAULT),
                (int) $row['id'],
            ]);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $row['id'];
        $_SESSION['last_activity'] = time();
        self::$user = self::present($row);
        self::$loaded = true;

        return self::$user;
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$loaded = true;
        self::destroySession();
    }

    private static function destroySession(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function requireUser(): array
    {
        $user = self::user();
        if ($user === null) {
            Response::error('Authentication is required for this request.', 401);
        }
        return $user;
    }

    public static function isStaff(): bool
    {
        $role = self::user()['role'] ?? null;
        return $role === self::ROLE_ADMIN || $role === self::ROLE_MANAGER;
    }

    public static function can(string $permission): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        if ($user['role'] === self::ROLE_ADMIN) {
            return true;
        }
        return $user['role'] === self::ROLE_MANAGER && in_array($permission, $user['permissions'], true);
    }

    /** Authenticated staff member with a specific permission (admin bypasses). */
    public static function requirePermission(string $permission): array
    {
        $user = self::requireUser();
        if (!self::isStaff()) {
            Response::error('You do not have access to this area.', 403);
        }
        if (!self::can($permission)) {
            Response::error('Your account does not include the "' . $permission . '" permission.', 403);
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== self::ROLE_ADMIN) {
            Response::error('Administrator access is required for this operation.', 403);
        }
        return $user;
    }

    /** Any authenticated staff member (administrator or manager). */
    public static function requireStaff(): array
    {
        $user = self::requireUser();
        if (!self::isStaff()) {
            Response::error('Institute staff access is required for this operation.', 403);
        }
        return $user;
    }
}
