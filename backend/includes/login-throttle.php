<?php
/**
 * Brute-force throttle for the password endpoints.
 *
 * Failed attempts are recorded in `login_attempts` (see
 * backend/migrations/003_login_attempts.sql). Once one email or IP has
 * accumulated 8 failures inside a 15-minute window, further attempts get
 * 429 before the password is even checked.
 *
 * The throttle must never break login: when the table is missing or the
 * database is unavailable, every function here returns without acting.
 *
 * Call sites:
 *
 *     require_once __DIR__ . '/login-throttle.php';
 *     login_throttle_check($email);          // 429 + exit when throttled
 *     login_throttle_fail($email);           // after a wrong password
 *     login_throttle_success($email);        // after a successful login
 */

/** @var int Failures tolerated per identity in the window. */
const GIRA_LOGIN_MAX_FAILURES = 8;

if (!function_exists('login_throttle_check')) {

    function login_throttle_conn(): ?PDO {
        static $conn = false;
        if ($conn === false) {
            try {
                require_once __DIR__ . '/../config/database.php';
                $db   = new Database();
                $conn = $db->getConnection();
            } catch (Throwable $e) {
                $conn = null;
            }
        }
        return $conn instanceof PDO ? $conn : null;
    }

    /** Refuse the request with 429 when the identity is throttled. */
    function login_throttle_check(string $email): void {
        $conn = login_throttle_conn();
        if (!$conn) {
            return;
        }
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        try {
            $stmt = $conn->prepare(
                'SELECT COUNT(*) FROM login_attempts
                 WHERE success = 0
                   AND attempted_at > (NOW() - INTERVAL 15 MINUTE)
                   AND (email = ? OR ip_address = ?)'
            );
            $stmt->execute([$email, $ip]);
            $failures = (int) $stmt->fetchColumn();

            if ($failures >= GIRA_LOGIN_MAX_FAILURES) {
                http_response_code(429);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Too many failed attempts. Please try again in 15 minutes.',
                ]);
                exit;
            }
        } catch (Throwable $e) {
            // Missing table or drifted schema: never block the login itself.
            error_log('Login throttle check failed: ' . $e->getMessage());
        }
    }

    /** Record a failed attempt for this identity. */
    function login_throttle_fail(string $email): void {
        $conn = login_throttle_conn();
        if (!$conn) {
            return;
        }
        try {
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            $conn->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, 0)')
                 ->execute([$email, $ip]);
        } catch (Throwable $e) {
            error_log('Login throttle record failed: ' . $e->getMessage());
        }
    }

    /** Clear the identity's history after a successful login. */
    function login_throttle_success(string $email): void {
        $conn = login_throttle_conn();
        if (!$conn) {
            return;
        }
        try {
            $conn->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
        } catch (Throwable $e) {
            // Best effort.
        }
    }
}
