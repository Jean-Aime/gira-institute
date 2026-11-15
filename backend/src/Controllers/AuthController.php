<?php

declare(strict_types=1);

namespace Gira\Controllers;

use Gira\Core\Audit;
use Gira\Core\Auth;
use Gira\Core\Csrf;
use Gira\Core\Database;
use Gira\Core\Request;
use Gira\Core\Response;
use Gira\Core\Validator;
use Gira\Services\Mailer;
use RuntimeException;

final class AuthController
{
    public function register(): void
    {
        $data = Request::body();
        $errors = Validator::check($data, [
            'full_name' => 'required|min:2|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|min:8|max:72|confirmed:password_confirmation',
        ]);
        Validator::abortIfInvalid($errors);

        $email = strtolower(trim((string) $data['email']));
        $fullName = trim((string) $data['full_name']);
        if (!Mailer::isConfigured()) {
            Response::error('Email verification is unavailable because SMTP is not configured.', 503);
        }
        if (Database::scalar('SELECT id FROM users WHERE LOWER(email) = ? LIMIT 1', [$email])) {
            Response::error('An account already exists with this email address.', 409, [
                'email' => 'This email is already registered. Try signing in instead.',
            ]);
        }
        if (!$this->allowCodeRequest($email, 'email_verification')) {
            Response::error('Too many verification requests. Please try again later.', 429);
        }

        $parts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        $username = $this->uniqueUsername($email, $parts[0] ?? 'member');
        $code = $this->newCode();
        $passwordHash = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        $userId = Database::transaction(function () use ($username, $email, $passwordHash, $fullName, $parts, $code): int {
            $id = Database::insert('users', [
                'username' => $username,
                'email' => $email,
                'password' => $passwordHash,
                'role' => Auth::ROLE_STUDENT,
                'full_name' => $fullName,
                'first_name' => $parts[0] ?? null,
                'last_name' => $parts[1] ?? null,
                'user_type' => 'student',
                'is_approved' => 1,
                'is_active' => 1,
                'email_verified' => 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->storeCode($id, 'email_verification', $code);
            return $id;
        });

        try {
            Mailer::sendCode($email, $code, 'email_verification');
        } catch (RuntimeException $error) {
            Database::transaction(static function () use ($userId): void {
                Database::execute('DELETE FROM auth_email_codes WHERE user_id = ?', [$userId]);
                Database::execute('DELETE FROM users WHERE id = ?', [$userId]);
            });
            error_log('Account verification email could not be sent: ' . $error->getMessage());
            Response::error('We could not send your verification email. Check the SMTP configuration and try again.', 503);
        }

        Audit::log($userId, 'account.register', 'user', $userId);
        Response::json(['verification_required' => true, 'email' => $email], 201);
    }

    public function login(): void
    {
        $data = Request::body();
        $errors = Validator::check($data, [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        Validator::abortIfInvalid($errors);

        $user = Auth::login(strtolower(trim((string) $data['email'])), (string) $data['password']);
        Csrf::rotate();
        Audit::log($user['id'], 'account.login', 'user', $user['id']);

        Response::json(['user' => $user, 'csrf_token' => Csrf::token()]);
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            Audit::log($user['id'], 'account.logout', 'user', $user['id']);
        }
        Auth::logout();
        Response::json(['signed_out' => true]);
    }

    public function me(): void
    {
        Response::json(['user' => Auth::user(), 'csrf_token' => Csrf::token()]);
    }

    public function verifyEmail(): void
    {
        $data = Request::body();
        Validator::abortIfInvalid(Validator::check($data, [
            'email' => 'required|email|max:255',
            'code' => 'required|min:6|max:6',
        ]));
        $email = strtolower(trim((string) $data['email']));
        $code = (string) $data['code'];
        if (!preg_match('/^\d{6}$/', $code)) {
            Response::error('Enter the six-digit verification code.', 422, ['code' => 'Enter the six-digit verification code.']);
        }

        $user = Database::one('SELECT id, email_verified FROM users WHERE LOWER(email) = ? LIMIT 1', [$email]);
        if (!$user) {
            Response::error('The verification code is invalid or expired.', 422);
        }
        if ((int) $user['email_verified'] === 1) {
            Response::error('The verification code is invalid or expired.', 422);
        }

        if (!$this->completeCodeAction((int) $user['id'], 'email_verification', $code)) {
            Response::error('The verification code is invalid or expired. Request a new code and try again.', 422);
        }
        Audit::log((int) $user['id'], 'account.email_verified', 'user', (int) $user['id']);
        Response::json(['verified' => true]);
    }

    public function resendVerification(): void
    {
        $data = Request::body();
        Validator::abortIfInvalid(Validator::check($data, ['email' => 'required|email|max:255']));
        $email = strtolower(trim((string) $data['email']));
        if (!$this->allowCodeRequest($email, 'email_verification')) {
            Response::json(['message' => 'If this address belongs to an unverified account, a code has been sent.']);
        }
        if (!Mailer::isConfigured()) {
            Response::error('Email delivery is unavailable because SMTP is not configured.', 503);
        }

        $user = Database::one(
            'SELECT id FROM users WHERE LOWER(email) = ? AND email_verified = 0 AND is_active = 1 LIMIT 1',
            [$email]
        );
        if ($user) {
            try {
                $this->issueCode((int) $user['id'], $email, 'email_verification');
            } catch (RuntimeException $error) {
                error_log('Resending account verification email failed: ' . $error->getMessage());
            }
        }
        Response::json(['message' => 'If this address belongs to an unverified account, a code has been sent.']);
    }

    public function forgotPassword(): void
    {
        $data = Request::body();
        Validator::abortIfInvalid(Validator::check($data, ['email' => 'required|email|max:255']));
        $email = strtolower(trim((string) $data['email']));
        if (!$this->allowCodeRequest($email, 'password_reset')) {
            Response::json(['message' => 'If an account exists for this address, a reset code has been sent.']);
        }
        if (!Mailer::isConfigured()) {
            Response::error('Password reset email is unavailable because SMTP is not configured.', 503);
        }

        $user = Database::one(
            'SELECT id FROM users WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1',
            [$email]
        );
        if ($user) {
            try {
                $this->issueCode((int) $user['id'], $email, 'password_reset');
            } catch (RuntimeException $error) {
                error_log('Password reset email could not be sent: ' . $error->getMessage());
            }
        }
        Response::json(['message' => 'If an account exists for this address, a reset code has been sent.']);
    }

    public function resetPassword(): void
    {
        $data = Request::body();
        Validator::abortIfInvalid(Validator::check($data, [
            'email' => 'required|email|max:255',
            'code' => 'required|min:6|max:6',
            'password' => 'required|min:8|max:72|confirmed:password_confirmation',
        ]));
        $email = strtolower(trim((string) $data['email']));
        $code = (string) $data['code'];
        if (!preg_match('/^\d{6}$/', $code)) {
            Response::error('Enter the six-digit reset code.', 422, ['code' => 'Enter the six-digit reset code.']);
        }

        $user = Database::one('SELECT id FROM users WHERE LOWER(email) = ? AND is_active = 1 LIMIT 1', [$email]);
        if (!$user || !$this->completeCodeAction(
            (int) $user['id'],
            'password_reset',
            $code,
            password_hash((string) $data['password'], PASSWORD_DEFAULT)
        )) {
            Response::error('The reset code is invalid or expired. Request a new code and try again.', 422);
        }

        Audit::log((int) $user['id'], 'account.password_reset', 'user', (int) $user['id']);
        Response::json(['password_reset' => true]);
    }

    public function changePassword(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'current_password' => 'required',
            'new_password' => 'required|min:8|max:72|confirmed:new_password_confirmation',
        ]);
        Validator::abortIfInvalid($errors);

        $hash = Database::scalar('SELECT password FROM users WHERE id = ?', [$user['id']]);
        if (!is_string($hash) || !password_verify((string) $data['current_password'], $hash)) {
            Response::error('Your current password is incorrect.', 422, [
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        Database::execute('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?', [
            password_hash((string) $data['new_password'], PASSWORD_DEFAULT),
            $user['id'],
        ]);
        Audit::log($user['id'], 'account.password_changed', 'user', $user['id']);

        Response::json(['updated' => true]);
    }

    public function updateProfile(): void
    {
        $user = Auth::requireUser();
        $data = Request::body();
        $errors = Validator::check($data, [
            'full_name' => 'required|min:2|max:255',
            'phone' => 'max:20',
            'bio' => 'max:2000',
        ]);
        Validator::abortIfInvalid($errors);

        $fullName = trim((string) $data['full_name']);
        $parts = preg_split('/\s+/', $fullName, 2) ?: [$fullName];
        Database::update('users', [
            'full_name' => $fullName,
            'first_name' => $parts[0] ?? null,
            'last_name' => $parts[1] ?? null,
            'phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            'bio' => trim((string) ($data['bio'] ?? '')) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$user['id']]);

        Audit::log($user['id'], 'account.profile_updated', 'user', $user['id']);
        Response::json(['user' => Auth::present(Database::one('SELECT * FROM users WHERE id = ?', [$user['id']]) ?? [])]);
    }

    private function uniqueUsername(string $email, string $firstName): string
    {
        $base = strtolower(preg_replace('/[^a-z0-9]+/i', '', $firstName) ?: 'member');
        $base = mb_substr($base, 0, 20);
        $candidate = $base;
        $suffix = 0;
        while (Database::scalar('SELECT id FROM users WHERE username = ? LIMIT 1', [$candidate])) {
            $suffix++;
            $candidate = mb_substr($base, 0, 18) . $suffix . random_int(10, 99);
            if ($suffix > 20) {
                $candidate = 'member' . bin2hex(random_bytes(4));
                break;
            }
        }
        return $candidate;
    }

    private function allowCodeRequest(string $email, string $purpose): bool
    {
        $emailHash = hash('sha256', strtolower(trim($email)));
        $ip = Request::ip();
        $emailRequests = (int) Database::scalar(
            'SELECT COUNT(*) FROM auth_email_code_requests
             WHERE email_hash = ? AND purpose = ? AND requested_at >= NOW() - INTERVAL 1 HOUR',
            [$emailHash, $purpose]
        );
        $ipRequests = (int) Database::scalar(
            'SELECT COUNT(*) FROM auth_email_code_requests
             WHERE ip_address = ? AND requested_at >= NOW() - INTERVAL 1 HOUR',
            [$ip]
        );
        if ($emailRequests >= 3 || $ipRequests >= 10) {
            return false;
        }

        Database::insert('auth_email_code_requests', [
            'email_hash' => $emailHash,
            'purpose' => $purpose,
            'ip_address' => $ip,
        ]);
        Database::execute(
            'DELETE FROM auth_email_code_requests WHERE requested_at < NOW() - INTERVAL 1 DAY'
        );
        return true;
    }

    private function issueCode(int $userId, string $email, string $purpose): void
    {
        $code = $this->newCode();
        $this->storeCode($userId, $purpose, $code);
        try {
            Mailer::sendCode($email, $code, $purpose);
        } catch (RuntimeException $error) {
            Database::execute(
                'UPDATE auth_email_codes SET consumed_at = NOW() WHERE user_id = ? AND purpose = ?',
                [$userId, $purpose]
            );
            throw $error;
        }
    }

    private function storeCode(int $userId, string $purpose, string $code): void
    {
        Database::execute(
            'INSERT INTO auth_email_codes (user_id, purpose, code_hash, expires_at, attempts, created_at, consumed_at)
             VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), 0, NOW(), NULL)
             ON DUPLICATE KEY UPDATE code_hash = VALUES(code_hash), expires_at = VALUES(expires_at),
                 attempts = 0, created_at = NOW(), consumed_at = NULL',
            [$userId, $purpose, password_hash($code, PASSWORD_DEFAULT)]
        );
    }

    private function newCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function completeCodeAction(int $userId, string $purpose, string $code, ?string $passwordHash = null): bool
    {
        return Database::transaction(static function () use ($userId, $purpose, $code, $passwordHash): bool {
            $challenge = Database::one(
                'SELECT id, code_hash, attempts, consumed_at, expires_at > NOW() AS unexpired
                 FROM auth_email_codes WHERE user_id = ? AND purpose = ? FOR UPDATE',
                [$userId, $purpose]
            );
            if (
                !$challenge
                || $challenge['consumed_at'] !== null
                || (int) $challenge['unexpired'] !== 1
                || (int) $challenge['attempts'] >= 5
            ) {
                return false;
            }
            if (!password_verify($code, (string) $challenge['code_hash'])) {
                Database::execute('UPDATE auth_email_codes SET attempts = attempts + 1 WHERE id = ?', [(int) $challenge['id']]);
                return false;
            }

            Database::execute('UPDATE auth_email_codes SET consumed_at = NOW() WHERE id = ?', [(int) $challenge['id']]);
            if ($purpose === 'email_verification') {
                Database::execute('UPDATE users SET email_verified = 1, updated_at = NOW() WHERE id = ?', [$userId]);
            } else {
                Database::execute(
                    'UPDATE users SET password = ?, email_verified = 1, updated_at = NOW() WHERE id = ?',
                    [$passwordHash, $userId]
                );
            }
            return true;
        });
    }
}
